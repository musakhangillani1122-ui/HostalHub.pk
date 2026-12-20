// assets/js/room-form.js - on the owner's rooms page, shows "6 rooms x 2 seats = 12 seats" while typing,
// and stops "free seats" from being more than the total.

(function () {
  var size  = document.getElementById('seats_per_room');
  var count = document.getElementById('room_count');
  var free  = document.getElementById('available_seats');
  var box   = document.getElementById('seatTotal');
  if (!size || !count || !free || !box) return;

  function update() {
    var s = parseInt(size.value, 10) || 0;
    var c = parseInt(count.value, 10) || 0;
    var total = s * c;
    box.innerHTML = c
      ? c + ' room' + (c > 1 ? 's' : '') + ' &times; ' + s + ' seat' + (s > 1 ? 's' : '') + ' = <strong>' + total + ' seats</strong>'
      : 'Total seats: <strong>-</strong>';
    free.max = total;                                     // the browser will not accept more free seats than the total
    if (free.value === '' && total) free.placeholder = 'up to ' + total;
  }

  size.addEventListener('change', update);
  count.addEventListener('input', update);
  update();
})();
