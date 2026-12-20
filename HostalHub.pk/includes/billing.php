<?php
// includes/billing.php - everything about money: plans, payments and subscriptions.
//
// Business rule of HostelHub.pk:
//   - Students use the website free.
//   - Owners pay a one-time verification fee + a monthly plan.
//   - Every payment is checked by the admin before it counts.
//   - When a plan ends, the owner's hostels are hidden from students until he renews.

/* ---------- Plans and prices ---------- */

// All plans that owners can buy, cheapest first.
function all_plans(): array {
    return db_all('SELECT * FROM plans WHERE is_active = 1 ORDER BY price ASC');
}

// One plan by its id (or null).
function find_plan(int $id): ?array {
    return db_one('SELECT * FROM plans WHERE id = ? AND is_active = 1', [$id]);
}

// How many months an owner can pay for at once.
function month_options(): array {
    return [1 => '1 month', 3 => '3 months', 12 => '12 months (2 months free)'];
}

// Price of a plan for some months. 12 months = pay for 10 (2 months free).
function plan_cost(array $plan, int $months): int {
    $paidMonths = ($months === 12) ? 10 : $months;
    return (int)$plan['price'] * $paidMonths;
}

// The ways an owner can pay.
function payment_methods(): array {
    return ['jazzcash' => 'JazzCash', 'easypaisa' => 'Easypaisa', 'bank' => 'Bank transfer'];
}

// Money as text: 2500 -> "Rs 2,500"
function rs($amount): string {
    return 'Rs ' . number_format((int)$amount);
}

// "999 hostels" really means unlimited.
function hostel_limit_text(int $max): string {
    return $max >= 999 ? 'Unlimited hostels' : ($max === 1 ? '1 hostel' : "Up to $max hostels");
}

/* ---------- The owner's plan right now ---------- */

// Returns the owner's latest plan with:
//   end_date  = last paid day
//   is_active = true while today <= end_date
//   days_left = days still paid (0 when expired)
// Returns null when the owner has never had an approved payment.
function owner_plan(int $ownerId): ?array {
    $row = db_one(
        "SELECT p.id AS plan_id, p.name, p.price, p.max_hostels, p.max_photos, p.top_placement, s.end_date
           FROM subscriptions s
           JOIN plans p ON p.id = s.plan_id
          WHERE s.owner_id = ? AND s.end_date >= s.start_date
          ORDER BY s.end_date DESC
          LIMIT 1",
        [$ownerId]
    );
    if (!$row) return null;

    $today = new DateTime('today');
    $end   = new DateTime($row['end_date']);
    $row['is_active'] = ($end >= $today);
    $row['days_left'] = $row['is_active'] ? $today->diff($end)->days + 1 : 0;   // +1: today counts too
    return $row;
}

// The owner's payment that is still waiting for the admin (or null).
function pending_payment(int $ownerId): ?array {
    return db_one(
        "SELECT pay.*, p.name AS plan_name
           FROM payments pay JOIN plans p ON p.id = pay.plan_id
          WHERE pay.owner_id = ? AND pay.status = 'pending'
          ORDER BY pay.created_at DESC, pay.id DESC LIMIT 1",
        [$ownerId]
    );
}

/* ---------- Checking what the owner typed ---------- */

// Checks method + transaction ID. Adds messages to $errors.
function check_payment_fields(string $method, string $txn, array &$errors): void {
    if (!array_key_exists($method, payment_methods())) {
        $errors[] = 'Choose how you paid (JazzCash, Easypaisa or bank).';
    }
    if (!preg_match('/^[A-Za-z0-9\-]{6,40}$/', $txn)) {
        $errors[] = 'Enter the transaction ID from your receipt (6 to 40 letters or numbers).';
    } elseif (db_val('SELECT id FROM payments WHERE transaction_id = ?', [$txn])) {
        // The same receipt cannot be used twice: this stops people re-using an old payment.
        $errors[] = 'This transaction ID has already been used.';
    }
}

// Saves the uploaded receipt picture. Returns the new file name, or null and an $error.
function save_receipt(?array $file, ?string &$error): ?string {
    $error = null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $error = 'Upload a screenshot of your payment receipt.';
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $error = 'The receipt could not be uploaded. Please try again.';
        return null;
    }
    if ($file['size'] > 3 * 1024 * 1024) {
        $error = 'The receipt picture must be smaller than 3 MB.';
        return null;
    }

    // Check the real content of the file, not its name: it must be a JPG, PNG or WEBP picture.
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($file['tmp_name']);
    if (!$info || !isset($allowed[$info['mime']])) {
        $error = 'The receipt must be a picture (JPG, PNG or WEBP).';
        return null;
    }

    // Save it with a random name, so nobody can guess the address of another owner's receipt.
    if (!is_dir(RECEIPT_DIR)) mkdir(RECEIPT_DIR, 0755, true);
    $name = 'receipt_' . bin2hex(random_bytes(12)) . '.' . $allowed[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], RECEIPT_DIR . '/' . $name)) {
        $error = 'The receipt could not be saved. Please try again.';
        return null;
    }
    return $name;
}

// Deletes a receipt picture (used when saving the payment fails).
function delete_receipt(?string $name): void {
    if ($name && is_file(RECEIPT_DIR . '/' . basename($name))) {
        unlink(RECEIPT_DIR . '/' . basename($name));
    }
}

/* ---------- The admin's decision ---------- */

// Admin approves a payment. The owner gets his plan for the paid months.
// If it was the registration payment, the owner's account is switched on too.
// Returns [true/false, message].
function approve_payment(int $paymentId, int $adminId): array {
    global $pdo;

    $pay = db_one(
        "SELECT pay.*, u.name AS owner_name, u.status AS owner_status, p.name AS plan_name
           FROM payments pay
           JOIN users u ON u.id = pay.owner_id
           JOIN plans p ON p.id = pay.plan_id
          WHERE pay.id = ?",
        [$paymentId]
    );
    if (!$pay || $pay['status'] !== 'pending') {
        return [false, 'This payment was not found or has already been checked.'];
    }
    if ($pay['owner_status'] === 'blocked') {
        return [false, 'This owner is blocked. Reject the payment instead.'];
    }

    // A transaction: either ALL of the changes below are saved, or none of them.
    $pdo->beginTransaction();
    try {
        $current = owner_plan((int)$pay['owner_id']);

        if ($current && $current['is_active'] && (int)$current['plan_id'] === (int)$pay['plan_id']) {
            // Same plan still running: the new months start the day after it ends.
            $start = (new DateTime($current['end_date']))->modify('+1 day');
        } else {
            // New owner, expired plan, or a change to another plan: it starts today.
            $start = new DateTime('today');
            if ($current && $current['is_active']) {
                // The old plan stops yesterday, so only one plan is running.
                db_run("UPDATE subscriptions SET end_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
                         WHERE owner_id = ? AND end_date >= CURDATE()", [$pay['owner_id']]);
            }
        }
        $end = (clone $start)->modify('+' . (PLAN_DAYS * (int)$pay['months'] - 1) . ' days');

        db_run('INSERT INTO subscriptions (owner_id, plan_id, payment_id, start_date, end_date) VALUES (?, ?, ?, ?, ?)',
            [$pay['owner_id'], $pay['plan_id'], $pay['id'], $start->format('Y-m-d'), $end->format('Y-m-d')]);

        db_run("UPDATE payments SET status = 'approved', checked_by = ?, decided_at = NOW() WHERE id = ?",
            [$adminId, $pay['id']]);

        if ($pay['purpose'] === 'registration' && $pay['owner_status'] === 'pending') {
            db_run("UPDATE users SET status = 'active' WHERE id = ?", [$pay['owner_id']]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();          // undo everything from this try block
        throw $e;
    }

    notify((int)$pay['owner_id'], 'Your payment of ' . rs($pay['amount']) . ' was approved. ' . $pay['plan_name']
        . ' plan active until ' . $end->format('d M Y') . '.', 'owner/plan.php');
    return [true, $pay['owner_name'] . ': ' . rs($pay['amount']) . ' approved. ' . $pay['plan_name']
                  . ' plan active until ' . $end->format('d M Y') . '.'];
}

// Admin rejects a payment, with a reason the owner can see.
// If it was the registration payment, the owner's account is rejected too.
function reject_payment(int $paymentId, int $adminId, string $note): array {
    $pay = db_one(
        "SELECT pay.*, u.name AS owner_name, u.status AS owner_status
           FROM payments pay JOIN users u ON u.id = pay.owner_id
          WHERE pay.id = ?",
        [$paymentId]
    );
    if (!$pay || $pay['status'] !== 'pending') {
        return [false, 'This payment was not found or has already been checked.'];
    }

    $note = mb_substr(trim($note) !== '' ? trim($note) : 'Payment could not be confirmed.', 0, 255);
    db_run("UPDATE payments SET status = 'rejected', admin_note = ?, checked_by = ?, decided_at = NOW() WHERE id = ?",
        [$note, $adminId, $pay['id']]);

    if ($pay['purpose'] === 'registration' && $pay['owner_status'] === 'pending') {
        db_run("UPDATE users SET status = 'blocked' WHERE id = ?", [$pay['owner_id']]);
    }
    notify((int)$pay['owner_id'], 'Your payment of ' . rs($pay['amount']) . ' was rejected: ' . $note, 'owner/plan.php');
    return [true, $pay['owner_name'] . ': payment of ' . rs($pay['amount']) . ' rejected.'];
}
