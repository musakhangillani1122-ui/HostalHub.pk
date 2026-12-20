// assets/js/photo-preview.js - shows the chosen picture before it is uploaded.
// Works on any <input type="file" data-preview="#imgId">.

document.querySelectorAll('input[type="file"][data-preview]').forEach(function (input) {
  var img = document.querySelector(input.dataset.preview);
  input.addEventListener('change', function () {
    var file = input.files[0];
    if (!file || !file.type.startsWith('image/')) {      // nothing chosen, or not a picture
      img.classList.add('d-none');
      return;
    }
    if (file.size > 4 * 1024 * 1024) {
      alert('This photo is bigger than 4 MB. Please choose a smaller one.');
      input.value = '';
      img.classList.add('d-none');
      return;
    }
    img.src = URL.createObjectURL(file);                  // a temporary address for the chosen file
    img.classList.remove('d-none');
  });
});
