<?php
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
?>
<?php include '../includes/header.php'; ?>
<script>window.APP_URL = '<?= APP_URL ?>';</script>

<!-- Leaflet CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>

<style>
#policeMap { height: 420px; border-radius: var(--radius-lg); border: 1px solid var(--border); z-index: 1; }
.station-card { display:flex; align-items:flex-start; gap:14px; padding:14px; background:var(--surface2); border:1px solid var(--border); border-radius:var(--radius); margin-bottom:10px; transition:all .2s; cursor:pointer; }
.station-card:hover { border-color:var(--red); background:var(--surface); transform:translateX(4px); }
.station-icon { font-size:28px; flex-shrink:0; }
.station-name { font-weight:600; font-size:15px; color:var(--text); margin-bottom:2px; }
.station-dist { font-size:12px; color:var(--red); font-weight:600; }
.station-addr { font-size:12px; color:var(--text3); margin-top:2px; }
.leaflet-popup-content-wrapper { background:var(--surface); color:var(--text); border:1px solid var(--border); border-radius:10px; }
.leaflet-popup-tip { background:var(--surface); }
</style>

<div class="page-wrap">
  <div class="container" style="max-width:960px">

    <div class="page-header anim-fade-up">
      <div class="flex-between flex-wrap" style="gap:12px">
        <div>
          <h1>🚔 Nearby Police Stations</h1>
          <p>Find the closest police stations to your current location</p>
        </div>
        <div style="display:flex;gap:10px">
          <button id="locateBtn" class="btn btn-primary">📍 Find Near Me</button>
          <a href="tel:100" class="btn btn-danger">🚔 Call Police 100</a>
        </div>
      </div>
    </div>

    <!-- Status Bar -->
    <div id="statusBar" class="alert alert-info anim-fade-up" style="margin-bottom:20px">
      📍 Click <strong>"Find Near Me"</strong> to detect your location and find nearby police stations.
    </div>

    <div class="grid-2" style="gap:20px;align-items:start">

      <!-- Map -->
      <div class="anim-fade-up anim-delay-1">
        <div class="card" style="padding:16px">
          <h3 style="margin-bottom:14px">🗺️ Live Map</h3>
          <div id="policeMap"></div>
          <div style="margin-top:12px;display:flex;gap:8px;flex-wrap:wrap">
            <span style="font-size:12px;color:var(--text3)">🔵 You &nbsp; 🔴 Police Stations</span>
          </div>
        </div>
      </div>

      <!-- Stations List -->
      <div class="anim-fade-up anim-delay-2">
        <h3 style="margin-bottom:14px">Stations Found <span id="stationCount" style="color:var(--text3);font-size:14px;font-weight:400"></span></h3>
        <div id="stationsList">
          <div style="text-align:center;padding:40px;color:var(--text3)">
            <div style="font-size:48px;margin-bottom:12px">🚔</div>
            <p>Click "Find Near Me" to load nearby police stations</p>
          </div>
        </div>

        <!-- Emergency Numbers -->
        <div class="card" style="margin-top:16px;background:rgba(230,57,70,0.06);border-color:rgba(230,57,70,0.2)">
          <h3 style="margin-bottom:14px;font-size:16px">📞 Emergency Helplines</h3>
          <div style="display:flex;flex-direction:column;gap:8px">
            <a href="tel:100"  class="sos-pill sos-police" style="text-align:center">🚔 Police: 100</a>
            <a href="tel:112"  class="sos-pill sos-emergency" style="text-align:center">🆘 Emergency: 112</a>
            <a href="tel:1091" class="sos-pill sos-women" style="text-align:center">👩 Women Helpline: 1091</a>
            <a href="tel:1930" class="sos-pill sos-cyber" style="text-align:center">💻 Cyber Crime: 1930</a>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<!-- Leaflet JS -->
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

<script>
let map, userMarker, stationMarkers = [];
let userLat, userLng;

// Init map centered on India
map = L.map('policeMap').setView([20.5937, 78.9629], 5);
L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
  attribution: '© OpenStreetMap contributors',
  maxZoom: 18
}).addTo(map);

// Custom icons
const userIcon = L.divIcon({
  html: '<div style="background:#4361ee;width:14px;height:14px;border-radius:50%;border:3px solid #fff;box-shadow:0 0 0 3px rgba(67,97,238,0.4)"></div>',
  iconSize: [14,14], iconAnchor: [7,7], className: ''
});
const policeIcon = L.divIcon({
  html: '<div style="background:#e63946;width:32px;height:32px;border-radius:50%;border:3px solid #fff;box-shadow:0 4px 12px rgba(230,57,70,0.5);display:flex;align-items:center;justify-content:center;font-size:16px">🚔</div>',
  iconSize: [32,32], iconAnchor: [16,16], className: ''
});

document.getElementById('locateBtn').addEventListener('click', function() {
  if (!navigator.geolocation) { showStatus('Geolocation not supported by your browser.', 'error'); return; }
  this.disabled = true;
  this.textContent = '⏳ Locating...';
  showStatus('📡 Getting your location...', 'info');

  navigator.geolocation.getCurrentPosition(pos => {
    userLat = pos.coords.latitude;
    userLng = pos.coords.longitude;

    // Update map
    map.setView([userLat, userLng], 14);
    if (userMarker) map.removeLayer(userMarker);
    userMarker = L.marker([userLat, userLng], { icon: userIcon })
      .addTo(map)
      .bindPopup('<strong>📍 You are here</strong>')
      .openPopup();

    // Reset button
    document.getElementById('locateBtn').disabled = false;
    document.getElementById('locateBtn').textContent = '🔄 Refresh';

    // Fetch police stations via Overpass API (OpenStreetMap)
    showStatus('🔍 Searching for police stations nearby...', 'info');
    fetchPoliceStations(userLat, userLng);

  }, err => {
    document.getElementById('locateBtn').disabled = false;
    document.getElementById('locateBtn').textContent = '📍 Find Near Me';
    showStatus('❌ Could not get location: ' + err.message, 'error');
  }, { enableHighAccuracy: true, timeout: 10000 });
});

function fetchPoliceStations(lat, lng) {
  // Overpass API query — finds police stations within 5km
  const radius = 5000;
  const query = `
    [out:json][timeout:25];
    (
      node["amenity"="police"](around:${radius},${lat},${lng});
      way["amenity"="police"](around:${radius},${lat},${lng});
      node["name"~"[Pp]olice|[Tt]hana|[Cc]hawki"](around:${radius},${lat},${lng});
    );
    out center;
  `;

  fetch('https://overpass-api.de/api/interpreter', {
    method: 'POST',
    body: query
  })
  .then(r => r.json())
  .then(data => {
    // Clear old markers
    stationMarkers.forEach(m => map.removeLayer(m));
    stationMarkers = [];

    const elements = data.elements || [];

    if (elements.length === 0) {
      showStatus('⚠️ No police stations found within 5km. Try calling 100 directly.', 'warning');
      document.getElementById('stationsList').innerHTML = `
        <div style="text-align:center;padding:32px;color:var(--text3)">
          <div style="font-size:40px;margin-bottom:10px">😔</div>
          <p>No stations found within 5km on OpenStreetMap data.</p>
          <a href="tel:100" class="btn btn-danger" style="margin-top:12px;display:inline-block">🚔 Call Police 100</a>
        </div>`;
      document.getElementById('stationCount').textContent = '(0 found)';
      return;
    }

    const stations = elements.map(el => {
      const elLat = el.lat || el.center?.lat;
      const elLng = el.lon || el.center?.lon;
      const dist = getDistanceKm(lat, lng, elLat, elLng);
      return {
        name: el.tags?.name || el.tags?.['name:en'] || 'Police Station',
        lat: elLat, lng: elLng,
        dist: dist,
        phone: el.tags?.phone || el.tags?.['contact:phone'] || null,
        addr: el.tags?.['addr:street'] || el.tags?.['addr:city'] || el.tags?.city || ''
      };
    }).sort((a,b) => a.dist - b.dist).slice(0, 10);

    showStatus(`✅ Found ${stations.length} police station(s) near you!`, 'success');
    document.getElementById('stationCount').textContent = `(${stations.length} found)`;

    let listHTML = '';
    stations.forEach((s, i) => {
      // Add marker
      const marker = L.marker([s.lat, s.lng], { icon: policeIcon })
        .addTo(map)
        .bindPopup(`<strong>${s.name}</strong><br>📏 ${s.dist.toFixed(2)} km away${s.phone ? '<br>📞 ' + s.phone : ''}`);
      stationMarkers.push(marker);

      // Draw line from user to station
      L.polyline([[lat, lng],[s.lat, s.lng]], {
        color: '#e63946', weight: 1.5, opacity: 0.4, dashArray: '5,8'
      }).addTo(map);

      listHTML += `
        <div class="station-card" onclick="map.setView([${s.lat},${s.lng}],16);stationMarkers[${i}].openPopup()">
          <div class="station-icon">🚔</div>
          <div style="flex:1">
            <div class="station-name">${s.name}</div>
            <div class="station-dist">📏 ${s.dist.toFixed(2)} km away</div>
            ${s.addr ? `<div class="station-addr">📍 ${s.addr}</div>` : ''}
            <div style="display:flex;gap:6px;margin-top:8px;flex-wrap:wrap">
              ${s.phone ? `<a href="tel:${s.phone}" class="btn btn-success btn-xs" onclick="event.stopPropagation()">📞 Call</a>` : '<a href="tel:100" class="btn btn-success btn-xs" onclick="event.stopPropagation()">📞 100</a>'}
              <a href="https://www.google.com/maps/dir/${lat},${lng}/${s.lat},${s.lng}" target="_blank" class="btn btn-ghost btn-xs" onclick="event.stopPropagation()">🗺 Directions</a>
            </div>
          </div>
        </div>`;
    });
    document.getElementById('stationsList').innerHTML = listHTML;

    // Fit map to show all
    const bounds = [[lat, lng], ...stations.map(s => [s.lat, s.lng])];
    map.fitBounds(bounds, { padding: [40, 40] });
  })
  .catch(err => {
    showStatus('❌ Could not fetch data. Please try again.', 'error');
    console.error(err);
  });
}

function getDistanceKm(lat1, lon1, lat2, lon2) {
  const R = 6371;
  const dLat = (lat2-lat1) * Math.PI/180;
  const dLon = (lon2-lon1) * Math.PI/180;
  const a = Math.sin(dLat/2)*Math.sin(dLat/2) +
            Math.cos(lat1*Math.PI/180)*Math.cos(lat2*Math.PI/180)*
            Math.sin(dLon/2)*Math.sin(dLon/2);
  return R * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));
}

function showStatus(msg, type='info') {
  const bar = document.getElementById('statusBar');
  bar.className = `alert alert-${type}`;
  bar.innerHTML = msg;
}
</script>

<?php include '../includes/footer.php'; ?>
