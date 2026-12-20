// assets/js/reject-reason.js - asks the admin WHY before rejecting.
// Any form with data-reject-reason asks for a reason and puts it in the hidden "note" field.
// The owner sees this reason on his "My plan" page.

document.querySelectorAll('form[data-reject-reason]').forEach(function (form) {
  form.addEventListener('submit', function (event) {
    var reason = prompt('Why are you rejecting this? The owner will see this reason.', 'Payment not received in our account');
    if (reason === null) {          // the admin clicked Cancel: do not send the form
      event.preventDefault();
      return;
    }
    form.querySelector('input[name="note"]').value = reason;
  });
});
