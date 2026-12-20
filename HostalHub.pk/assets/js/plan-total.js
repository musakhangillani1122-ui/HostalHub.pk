// assets/js/plan-total.js - the "choose a plan and pay" form.
// 1. Updates the bill (plan cost + total) when the owner picks another plan or number of months.
// 2. On the Register page: shows the payment part only when "Hostel owner" is chosen.
// Note: the server calculates the real amount again. This is only to show it to the owner.

(function () {
  var form = document.querySelector('[data-plan-form]');
  if (!form) return;                                   // this page has no plan form

  var fee      = parseInt(form.dataset.fee, 10) || 0;
  var months   = document.getElementById('months');    // only on the renew page
  var planLine = document.getElementById('planLine');
  var planCost = document.getElementById('planCost');
  var total    = document.getElementById('totalAmount');

  function rs(n) { return 'Rs ' + n.toLocaleString('en-US'); }

  function updateBill() {
    var plan = form.querySelector('input[name="plan_id"]:checked');
    if (!plan) return;
    var m = months ? parseInt(months.value, 10) : 1;
    var paidMonths = (m === 12) ? 10 : m;              // 12 months = pay for 10
    var cost = parseInt(plan.dataset.price, 10) * paidMonths;
    planLine.textContent = plan.dataset.name + ' plan, ' + m + ' month(s)';
    planCost.textContent = rs(cost);
    total.textContent = rs(fee + cost);
  }

  form.querySelectorAll('input[name="plan_id"]').forEach(function (r) { r.addEventListener('change', updateBill); });
  if (months) months.addEventListener('change', updateBill);
  updateBill();

  // Register page: show or hide the owner's payment part.
  var roles   = document.querySelectorAll('input[name="role"]');
  var section = document.getElementById('ownerPay');
  var fields  = form.querySelectorAll('[data-pay-required]');

  function setRequired(on) {
    fields.forEach(function (f) { f.required = on; });
  }

  if (roles.length && section) {
    function toggle() {
      var isOwner = document.querySelector('input[name="role"]:checked').value === 'owner';
      section.classList.toggle('d-none', !isOwner);
      var uni = document.getElementById('studentUni');
      if (uni) uni.classList.toggle('d-none', isOwner);      // the university question is for students
      setRequired(isOwner);                            // students must not be asked for a receipt
    }
    roles.forEach(function (r) { r.addEventListener('change', toggle); });
    toggle();
  } else {
    setRequired(true);                                 // renew page: always required
  }
})();
