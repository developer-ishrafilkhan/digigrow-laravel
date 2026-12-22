// Static-copy behaviour: submenu toggles, mobile menu, live countdown.
document.querySelectorAll('.nav-group-toggle[aria-controls]').forEach(function (btn) {
  btn.addEventListener('click', function () {
    var menu = document.getElementById(btn.getAttribute('aria-controls'));
    var open = btn.getAttribute('aria-expanded') === 'true';
    btn.setAttribute('aria-expanded', open ? 'false' : 'true');
    if (menu) menu.hidden = open;
  });
});
var toggle = document.querySelector('.mobile-menu-toggle');
var nav = document.getElementById('dashboard-navigation');
if (toggle && nav) {
  toggle.addEventListener('click', function () {
    var open = toggle.getAttribute('aria-expanded') === 'true';
    toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
    document.querySelector('.dashboard-shell').classList.toggle('nav-open', !open);
    nav.classList.toggle('is-open', !open);
  });
}
var cd = document.querySelector('.QVkxGW_digitalClockCountdown');
if (cd) {
  var tick = function () {
    // seconds until next 09:00 IST
    var now = new Date(), ist = new Date(now.getTime() + (now.getTimezoneOffset() + 330) * 60000);
    var t = new Date(ist); t.setHours(9, 0, 0, 0); if (t <= ist) t.setDate(t.getDate() + 1);
    var s = Math.floor((t - ist) / 1000), p = function (n) { return String(n).padStart(2, '0'); };
    cd.firstChild.nodeValue = p(Math.floor(s / 3600)) + ':' + p(Math.floor(s / 60) % 60) + ':' + p(s % 60);
  };
  tick(); setInterval(tick, 1000);
}
