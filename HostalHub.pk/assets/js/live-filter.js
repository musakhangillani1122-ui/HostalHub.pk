// assets/js/live-filter.js - live filters on the search page.
// Changing a drop-down or tick box searches at once; typing waits until the user stops for a moment.

(function () {
  var form = document.getElementById('searchForm');
  if (!form) return;

  var timer = null;
  function searchNow() { form.submit(); }

  // Drop-downs, tick boxes and the sort box (which is outside the form but belongs to it)
  document.querySelectorAll('#searchForm select, #searchForm input[type="checkbox"], select[form="searchForm"], input[type="radio"][form="searchForm"]')
    .forEach(function (el) { el.addEventListener('change', searchNow); });

  // Text and number boxes: wait 700 ms after the last key, so we do not search on every letter
  form.querySelectorAll('input[type="search"], input[type="number"]').forEach(function (el) {
    el.addEventListener('input', function () {
      clearTimeout(timer);
      timer = setTimeout(function () {
        var min = form.querySelector('[name="rent_min"]').value;
        var max = form.querySelector('[name="rent_max"]').value;
        if (min && max && parseInt(min, 10) > parseInt(max, 10)) return;   // wait until the range makes sense
        searchNow();
      }, 700);
    });
  });
})();
