// assets/js/form-check.js - checks forms in the browser before they are sent.
// Any <form class="needs-check"> shows red messages under wrong fields instead of sending.
// (PHP checks everything again on the server: the browser check is only to help the user.)

document.querySelectorAll('form.needs-check').forEach(function (form) {
  form.addEventListener('submit', function (event) {
    if (!form.checkValidity()) {
      event.preventDefault();
      event.stopPropagation();
      var firstBad = form.querySelector(':invalid');
      if (firstBad) firstBad.focus();
    }
    form.classList.add('was-validated');              // Bootstrap colours the fields green / red
  });
});
