// assets/js/booking-modal.js - when a student presses "Book this room", the pop-up opens
// with that room already selected, and the cursor goes to the date box.

(function () {
  var modal = document.getElementById('bookModal');
  if (!modal) return;

  modal.addEventListener('show.bs.modal', function (event) {
    var button = event.relatedTarget;                       // the button that opened the pop-up
    var roomId = button && button.getAttribute('data-room');
    if (roomId) modal.querySelector('#room_id').value = roomId;
  });
  modal.addEventListener('shown.bs.modal', function () {
    modal.querySelector('#move_in_date').focus();
  });
})();
