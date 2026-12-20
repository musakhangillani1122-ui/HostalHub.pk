// assets/js/password-toggle.js - adds an eye button to every password box.
// Click the eye to show the password, click again to hide it.

document.querySelectorAll('input[type="password"]').forEach(function (input) {

  // 1. Put the box inside a Bootstrap "input-group" so the button sits right next to it
  var group = document.createElement('div');
  group.className = 'input-group';
  input.parentNode.insertBefore(group, input);
  group.appendChild(input);

  // 2. Make the eye button
  var btn = document.createElement('button');
  btn.type = 'button';                 // "button" so clicking it does NOT submit the form
  btn.className = 'btn btn-outline-secondary';
  btn.setAttribute('aria-label', 'Show password');
  btn.innerHTML = '<i class="bi bi-eye"></i>';
  group.appendChild(btn);

  // 3. On click: switch between hidden (dots) and visible (text)
  btn.addEventListener('click', function () {
    var isHidden = (input.type === 'password');
    input.type = isHidden ? 'text' : 'password';
    btn.innerHTML = isHidden ? '<i class="bi bi-eye-slash"></i>' : '<i class="bi bi-eye"></i>';
    btn.setAttribute('aria-label', isHidden ? 'Hide password' : 'Show password');
  });
});
