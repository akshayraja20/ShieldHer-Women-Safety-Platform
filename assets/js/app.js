/* ═══════════════════════════════════════════════
   ShieldHer — Main JavaScript
═══════════════════════════════════════════════ */

// ── Theme ──────────────────────────────────────
(function () {
  const saved = document.cookie.match(/sh_theme=([^;]+)/)?.[1] || 'dark';
  document.documentElement.setAttribute('data-theme', saved);

  const btn = document.getElementById('themeToggle');
  if (!btn) return;
  btn.addEventListener('click', () => {
    const cur  = document.documentElement.getAttribute('data-theme');
    const next = cur === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    document.cookie = `sh_theme=${next};path=/;max-age=31536000`;
  });
})();

// ── Mobile Nav ─────────────────────────────────
const navToggle = document.getElementById('navToggle');
const navLinks  = document.getElementById('navLinks');
if (navToggle && navLinks) {
  navToggle.addEventListener('click', () => {
    navLinks.classList.toggle('open');
    const spans = navToggle.querySelectorAll('span');
    navLinks.classList.contains('open')
      ? spans.forEach((s, i) => { if (i===0) s.style.transform='rotate(45deg) translate(5px,5px)'; if (i===1) s.style.opacity='0'; if (i===2) s.style.transform='rotate(-45deg) translate(5px,-5px)'; })
      : spans.forEach(s => { s.style.transform=''; s.style.opacity=''; });
  });
  document.addEventListener('click', e => {
    if (!navToggle.contains(e.target) && !navLinks.contains(e.target)) {
      navLinks.classList.remove('open');
    }
  });
}

// ── OTP Input ──────────────────────────────────
function initOTPInputs() {
  const inputs = document.querySelectorAll('.otp-inputs input');
  const hidden = document.getElementById('otp_combined');
  if (!inputs.length || !hidden) return;

  function syncOTP() {
    hidden.value = [...inputs].map(i => i.value).join('');
    inputs.forEach(i => i.classList.toggle('filled', i.value.length === 1));
  }

  inputs.forEach((inp, i) => {
    inp.addEventListener('input', () => {
      inp.value = inp.value.replace(/\D/g, '').slice(-1);
      if (inp.value && inputs[i+1]) inputs[i+1].focus();
      syncOTP();
    });
    inp.addEventListener('keydown', e => {
      if (e.key === 'Backspace' && !inp.value && inputs[i-1]) inputs[i-1].focus();
    });
    inp.addEventListener('paste', e => {
      const text = e.clipboardData.getData('text').replace(/\D/g, '').slice(0,6);
      inputs.forEach((inp2, idx) => inp2.value = text[idx] || '');
      if (inputs[5]) inputs[5].focus();
      syncOTP(); e.preventDefault();
    });
  });

  // Sync before any form submit
  document.querySelectorAll('form').forEach(f => {
    f.addEventListener('submit', syncOTP);
  });
}
initOTPInputs();

// ── Panic Button ────────────────────────────────
const panicBtn = document.getElementById('panicBtn');
if (panicBtn) {
  panicBtn.addEventListener('click', function () {
    if (!confirm('🚨 Send EMERGENCY ALERT to all your contacts?')) return;

    panicBtn.disabled = true;
    panicBtn.querySelector('.panic-icon').textContent = '⏳';
    panicBtn.querySelector('.panic-label').textContent = 'Sending...';

    function sendAlert(lat, lng) {
      fetch(APP_URL + '/api/panic.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ lat, lng })
      })
      .then(r => r.json())
      .then(data => {
        if (data.success) {
          panicBtn.querySelector('.panic-icon').textContent = '✅';
          panicBtn.querySelector('.panic-label').textContent = 'SENT!';
          panicBtn.style.background = 'radial-gradient(circle, #00d97e, #00b368)';
          panicBtn.style.boxShadow = '0 0 0 6px rgba(0,217,126,0.2), 0 8px 32px rgba(0,217,126,0.4)';
          showToast('🚨 Alert sent to ' + (data.contacts_notified || 'your') + ' contacts!', 'success');
          // Also trigger phone vibration if available
          if (navigator.vibrate) navigator.vibrate([200, 100, 200, 100, 500]);
        } else {
          resetPanic(data.error || 'Failed to send alert');
        }
      })
      .catch(() => resetPanic('Network error. Try again.'));
    }

    if (navigator.geolocation) {
      navigator.geolocation.getCurrentPosition(
        pos => sendAlert(pos.coords.latitude, pos.coords.longitude),
        ()   => sendAlert(null, null),
        { enableHighAccuracy: true, timeout: 5000 }
      );
    } else {
      sendAlert(null, null);
    }
  });
}

function resetPanic(msg) {
  if (!panicBtn) return;
  panicBtn.disabled = false;
  panicBtn.querySelector('.panic-icon').textContent = '🆘';
  panicBtn.querySelector('.panic-label').textContent = 'SOS';
  panicBtn.style.background = '';
  panicBtn.style.boxShadow = '';
  showToast(msg, 'error');
}

// ── Live Location Tracker ───────────────────────
let watchId = null;

function initTracker() {
  const startBtn  = document.getElementById('startTrack');
  const stopBtn   = document.getElementById('stopTrack');
  const statusEl  = document.getElementById('trackStatus');
  const coordsEl  = document.getElementById('trackCoords');
  if (!startBtn) return;

  startBtn.addEventListener('click', () => {
    if (!navigator.geolocation) { showToast('Geolocation not supported', 'error'); return; }
    startBtn.disabled = true;
    stopBtn.disabled = false;
    if (statusEl) statusEl.innerHTML = '🔵 Acquiring location...';

    watchId = navigator.geolocation.watchPosition(pos => {
      const { latitude: lat, longitude: lng, accuracy } = pos.coords;
      if (statusEl) statusEl.innerHTML = '🟢 <strong>Sharing live location</strong>';
      if (coordsEl) coordsEl.textContent = `${lat.toFixed(6)}, ${lng.toFixed(6)}  ±${Math.round(accuracy)}m`;

      fetch(APP_URL + '/api/location.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ lat, lng, accuracy })
      });
    }, err => {
      if (statusEl) statusEl.innerHTML = '❌ Error: ' + err.message;
      startBtn.disabled = false;
    }, { enableHighAccuracy: true, maximumAge: 3000 });
  });

  stopBtn.addEventListener('click', () => {
    if (watchId) { navigator.geolocation.clearWatch(watchId); watchId = null; }
    if (statusEl) statusEl.innerHTML = '⏸ Location sharing stopped';
    startBtn.disabled = false;
    stopBtn.disabled = true;
  });
}
initTracker();

// ── Safety Timer Countdown ──────────────────────
function initTimer() {
  const display    = document.getElementById('timerDisplay');
  const confirmBtn = document.getElementById('confirmSafe');
  if (!display) return;

  const expiresAt = parseInt(display.dataset.expires || '0', 10) * 1000;
  if (!expiresAt) return;

  function tick() {
    const remaining = expiresAt - Date.now();
    if (remaining <= 0) {
      display.textContent = '00:00';
      display.className = 'timer-display danger';
      return;
    }
    const m = Math.floor(remaining / 60000);
    const s = Math.floor((remaining % 60000) / 1000);
    display.textContent = `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
    if (remaining < 60000)       display.className = 'timer-display danger';
    else if (remaining < 180000) display.className = 'timer-display warning';
    else                         display.className = 'timer-display';
    setTimeout(tick, 500);
  }
  tick();

  if (confirmBtn) {
    confirmBtn.addEventListener('click', () => {
      confirmBtn.disabled = true;
      confirmBtn.textContent = 'Confirming...';
      fetch(APP_URL + '/api/timer.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'complete' })
      }).then(r => r.json()).then(d => {
        if (d.success) {
          display.className = 'timer-display safe';
          display.textContent = '✅ Safe!';
          confirmBtn.textContent = 'Confirmed!';
          showToast('You are marked as safe!', 'success');
        }
      });
    });
  }
}
initTimer();

// ── Upload Area ──────────────────────────────────
document.querySelectorAll('.upload-area').forEach(area => {
  const input = area.querySelector('input[type=file]');
  const label = area.querySelector('.upload-label');
  if (!input) return;

  area.addEventListener('click', () => input.click());
  area.addEventListener('dragover', e => { e.preventDefault(); area.style.borderColor='var(--red)'; });
  area.addEventListener('dragleave', () => area.style.borderColor='');
  area.addEventListener('drop', e => {
    e.preventDefault(); area.style.borderColor='';
    if (e.dataTransfer.files[0]) {
      const dt = new DataTransfer();
      dt.items.add(e.dataTransfer.files[0]);
      input.files = dt.files;
      if (label) label.textContent = '📎 ' + e.dataTransfer.files[0].name;
    }
  });
  input.addEventListener('change', function() {
    if (this.files[0] && label) label.textContent = '📎 ' + this.files[0].name;
  });
});

// ── Password Strength ────────────────────────────
const pwInput = document.getElementById('password');
const pwBar   = document.getElementById('pwStrengthFill');
const pwLabel = document.getElementById('pwStrengthLabel');
if (pwInput) {
  pwInput.addEventListener('input', () => {
    const v = pwInput.value;
    let score = 0;
    if (v.length >= 8) score++;
    if (/[A-Z]/.test(v)) score++;
    if (/[0-9]/.test(v)) score++;
    if (/[^a-zA-Z0-9]/.test(v)) score++;
    const colors = ['','#e63946','#ffb800','#4cc9f0','#00d97e'];
    const labels = ['','Weak','Fair','Good','Strong'];
    if (pwBar) { pwBar.style.width = (score*25)+'%'; pwBar.style.background = colors[score]; }
    if (pwLabel) { pwLabel.textContent = score ? labels[score] : ''; pwLabel.style.color = colors[score]; }
  });
}

// ── Toast ─────────────────────────────────────────
function showToast(msg, type='info') {
  const t = document.createElement('div');
  t.className = `flash flash-${type}`;
  t.style.cssText = 'position:fixed;bottom:24px;right:24px;top:auto;left:auto;transform:none;min-width:260px;z-index:9999;animation:slideIn .3s ease';
  t.innerHTML = `<span>${msg}</span><button onclick="this.parentElement.remove()">✕</button>`;
  document.body.appendChild(t);
  setTimeout(() => t?.remove(), 5000);
}
window.showToast = showToast;

// ── Animate cards on scroll ──────────────────────
function initScrollAnim() {
  const cards = document.querySelectorAll('.card-stagger');
  if (!cards.length) return;
  const io = new IntersectionObserver(entries => {
    entries.forEach((e, i) => {
      if (e.isIntersecting) {
        e.target.style.animationDelay = (i * 0.07) + 's';
        e.target.style.opacity = '1';
        e.target.style.animation = `fadeUp .5s ${(i*0.07)}s ease both`;
        io.unobserve(e.target);
      }
    });
  }, { threshold: 0.1 });
  cards.forEach(c => io.observe(c));
}
initScrollAnim();

// ── Confirm buttons ──────────────────────────────
document.querySelectorAll('[data-confirm]').forEach(el => {
  el.addEventListener('click', e => {
    if (!confirm(el.dataset.confirm)) e.preventDefault();
  });
});

// ── Copy to clipboard ────────────────────────────
window.copyToClipboard = function(text, btn) {
  navigator.clipboard.writeText(text).then(() => {
    if (btn) { const orig = btn.textContent; btn.textContent = '✅ Copied!'; setTimeout(() => btn.textContent = orig, 2000); }
    showToast('Copied to clipboard!', 'success');
  });
};

// ── Detect location helper ───────────────────────
window.detectLocation = function(latId, lngId, displayId, callback) {
  if (!navigator.geolocation) { showToast('Location not supported', 'error'); return; }
  navigator.geolocation.getCurrentPosition(pos => {
    const lat = pos.coords.latitude, lng = pos.coords.longitude;
    if (latId) document.getElementById(latId).value = lat;
    if (lngId) document.getElementById(lngId).value = lng;
    if (displayId) document.getElementById(displayId).value = lat.toFixed(6) + ', ' + lng.toFixed(6);
    showToast('📍 Location detected!', 'success');
    if (callback) callback(lat, lng);
  }, () => showToast('Could not get location. Please allow access.', 'error'), { enableHighAccuracy: true });
};

// ── APP_URL global (set from PHP via inline script in pages) ──
if (typeof APP_URL === 'undefined') window.APP_URL = '';
