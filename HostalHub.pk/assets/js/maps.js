// assets/js/maps.js - all maps of HostelHub.pk (Leaflet + OpenStreetMap, free and without an API key).
// Three kinds of map, chosen by an attribute on a <div>:
//   data-map         one hostel:   data-lat, data-lng, data-title
//   data-map-list    many hostels: data-points = JSON [{lat, lng, name, url, rent, free}]
//   data-map-picker  the owner drops a pin: fills the inputs #latitude and #longitude
// The maps need internet (the map pictures come from openstreetmap.org).

(function () {
  var TILES = 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png';
  var CREDIT = '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>';

  // No internet or Leaflet did not load: show a short message instead of an empty box.
  if (typeof L === 'undefined') {
    document.querySelectorAll('[data-map], [data-map-list], [data-map-picker]').forEach(function (box) {
      box.innerHTML = '<div class="hh-map-off"><i class="bi bi-wifi-off"></i> The map needs an internet connection.</div>';
    });
    return;
  }

  function baseMap(box, lat, lng, zoom) {
    var map = L.map(box, { scrollWheelZoom: false }).setView([lat, lng], zoom);
    L.tileLayer(TILES, { maxZoom: 19, attribution: CREDIT }).addTo(map);
    // A map inside a hidden part (tab, collapse) must be resized when it is shown.
    var parent = box.closest('.collapse, .tab-pane');
    if (parent) parent.addEventListener('shown.bs.collapse', function () { map.invalidateSize(); });
    return map;
  }

  // A round teal pin (the same look everywhere)
  function pin(label) {
    return L.divIcon({ className: 'hh-pin', html: '<span>' + (label || '<i class="bi bi-house-door-fill"></i>') + '</span>',
                       iconSize: [34, 34], iconAnchor: [17, 34], popupAnchor: [0, -30] });
  }

  function esc(t) { var d = document.createElement('div'); d.textContent = t; return d.innerHTML; }

  // 1. One hostel
  document.querySelectorAll('[data-map]').forEach(function (box) {
    var lat = parseFloat(box.dataset.lat), lng = parseFloat(box.dataset.lng);
    var map = baseMap(box, lat, lng, 15);
    L.marker([lat, lng], { icon: pin() }).addTo(map).bindPopup('<strong>' + esc(box.dataset.title || '') + '</strong>');
  });

  // 2. Many hostels (search results)
  document.querySelectorAll('[data-map-list]').forEach(function (box) {
    var points = JSON.parse(box.dataset.points || '[]');
    var map = baseMap(box, 30.3753, 69.3451, 5);          // Pakistan, until we know the hostels
    var group = [];
    points.forEach(function (p) {
      var m = L.marker([p.lat, p.lng], { icon: pin(p.free > 0 ? null : '<i class="bi bi-x-lg"></i>') }).addTo(map);
      m.bindPopup('<strong>' + esc(p.name) + '</strong><br>from ' + esc(p.rent) + ' &middot; ' +
                  (p.free > 0 ? p.free + ' free seats' : 'Full') + '<br><a href="' + p.url + '">View &amp; book</a>');
      group.push([p.lat, p.lng]);
    });
    if (group.length === 1) map.setView(group[0], 15);
    if (group.length > 1) map.fitBounds(group, { padding: [30, 30], maxZoom: 15 });
    // The search map sits in a "Show on map" box that opens later
    var holder = box.closest('.collapse');
    if (holder) holder.addEventListener('shown.bs.collapse', function () {
      map.invalidateSize();
      if (group.length > 1) map.fitBounds(group, { padding: [30, 30], maxZoom: 15 });
    });
  });

  // 3. Owner: drop a pin on the hostel
  document.querySelectorAll('[data-map-picker]').forEach(function (box) {
    var latIn = document.getElementById('latitude'), lngIn = document.getElementById('longitude');
    var status = document.getElementById('pinStatus');
    var centres = JSON.parse(box.dataset.centres || '{}');
    var cityIn = document.getElementById('city');
    var has = latIn.value !== '' && lngIn.value !== '';
    var start = has ? [parseFloat(latIn.value), parseFloat(lngIn.value)]
                    : (centres[cityIn && cityIn.value] || [34.0151, 71.5249]);
    var map = baseMap(box, start[0], start[1], has ? 16 : 13);
    var marker = null;

    function place(lat, lng, zoomIn) {
      lat = Math.round(lat * 1e6) / 1e6; lng = Math.round(lng * 1e6) / 1e6;
      if (!marker) {
        marker = L.marker([lat, lng], { icon: pin(), draggable: true }).addTo(map);
        marker.on('dragend', function () { var p = marker.getLatLng(); place(p.lat, p.lng); });
      } else {
        marker.setLatLng([lat, lng]);
      }
      latIn.value = lat; lngIn.value = lng;
      if (zoomIn) map.setView([lat, lng], 17);
      if (status) { status.className = 'small text-success'; status.innerHTML = '<i class="bi bi-check-circle-fill"></i> Pinned. Drag the pin to adjust it.'; }
    }
    if (has) place(start[0], start[1]);
    map.on('click', function (e) { place(e.latlng.lat, e.latlng.lng); });

    // Moving to another city moves the map there (only before a pin is placed)
    if (cityIn) cityIn.addEventListener('change', function () {
      var c = centres[cityIn.value.trim()];
      if (c && !marker) map.setView(c, 13);
    });

    // Typing numbers by hand also moves the pin
    [latIn, lngIn].forEach(function (inp) {
      inp.addEventListener('change', function () {
        var a = parseFloat(latIn.value), b = parseFloat(lngIn.value);
        if (!isNaN(a) && !isNaN(b)) place(a, b, true);
      });
    });

    // "Use my location" (when the owner is standing at the hostel)
    var here = document.getElementById('pinHere');
    if (here) here.addEventListener('click', function () {
      if (!navigator.geolocation) { alert('Your browser cannot find your location. Click on the map instead.'); return; }
      here.disabled = true;
      navigator.geolocation.getCurrentPosition(function (pos) {
        here.disabled = false; place(pos.coords.latitude, pos.coords.longitude, true);
      }, function () {
        here.disabled = false; alert('Location was not allowed. Click on the map to place the pin instead.');
      }, { enableHighAccuracy: true, timeout: 10000 });
    });

    // "Find" an address or area (OpenStreetMap search), then the owner fixes the exact spot
    var findBtn = document.getElementById('pinFind'), findIn = document.getElementById('pinSearch');
    function find() {
      var q = findIn.value.trim();
      if (!q) return;
      findBtn.disabled = true;
      fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=pk&q=' + encodeURIComponent(q))
        .then(function (r) { return r.json(); })
        .then(function (list) {
          findBtn.disabled = false;
          if (!list.length) { alert('Place not found. Try the area name, for example "University Town Peshawar".'); return; }
          map.setView([parseFloat(list[0].lat), parseFloat(list[0].lon)], 16);
          if (status) { status.className = 'small text-primary'; status.innerHTML = '<i class="bi bi-hand-index"></i> Now click on your hostel to drop the pin.'; }
        })
        .catch(function () { findBtn.disabled = false; alert('Search did not work. Move the map and click on your hostel instead.'); });
    }
    if (findBtn) findBtn.addEventListener('click', find);
    if (findIn) findIn.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); find(); } });
  });
})();
