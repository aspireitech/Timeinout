<?php
// "Talk to us" corner chat on the public pages: a time picker for a 10-minute call (open times from call_slots(), or the booking
// link from /super → Settings, or a call-back form until one is set) and a short message form that goes to the sales inbox
// (POST /talk). No third-party script; answers are written here, a person replies to every message.
$_tk_book = booking_on();
$_tk_aw = (string) setting('gads_id', '');
$_tk_conv = $_tk_aw !== '' && setting('gads_label_lead', '') !== '' ? $_tk_aw . '/' . setting('gads_label_lead', '') : ''; // Google Ads "Lead" when a chat form is sent
$_tk_days = founding_left() ? FOUNDING_TRIAL_DAYS : trial_length();
$_tk_phone = trim((string) setting('outreach_phone', ''));
$_tk_plans = [];
foreach (plans() as $_p) {
    $_tk_plans[] = $_p['name'] . ' ' . $_p['price'] . ' (' . strtolower($_p['limit']) . ')';
}
$_tk_answers = [
    'price' => (free_plan_on() ? 'Free for up to 10 people, for as long as you like. ' : '')
        . 'Paid plans: ' . implode(', ', $_tk_plans) . '. Every plan starts with ' . $_tk_days . ' days free, no card.'
        . (founding_left() ? ' Founding offer: 50% off for life for the first customers.' : ''),
    'need'  => 'Just a tablet or phone by the door: any iPad, Android tablet or phone with a web browser. Nothing to install. '
        . 'You run it from your own computer or phone.',
    'setup' => 'Yes. Send us your list of students, staff or members in any format (Excel, CSV, even a photo) and we import it and '
        . 'set up the kiosk with you. Most places are ready the same day.',
    'safe'  => 'Sign-in codes are emailed, contact details are stored encrypted, every change is in an audit log, and pickups '
        . 'only go to the adults you approve. Your data is never sold or shared.',
];
$_tk_name = cfg('app_name');
?>
<style>
.tk-btn { position: fixed; right: 18px; bottom: 18px; z-index: 70; display: flex; align-items: center; gap: 8px; border: 0; border-radius: 999px;
  background: #5B4CE0; color: #fff; font: 700 15px/1 "Plus Jakarta Sans", system-ui, -apple-system, Arial, sans-serif; padding: 14px 18px 14px 15px;
  box-shadow: 0 10px 30px rgba(91,76,224,.38); cursor: pointer; transition: transform .2s ease; }
.tk-btn:hover { transform: translateY(-2px); }
.tk-btn svg { width: 22px; height: 22px; flex: none; }
.tk-btn .tk-dot { width: 9px; height: 9px; border-radius: 50%; background: #3DDC97; box-shadow: 0 0 0 2px #5B4CE0; margin-left: -2px; }
.tk { position: fixed; right: 18px; bottom: 84px; z-index: 71; width: 370px; max-width: calc(100vw - 24px); height: min(600px, calc(100vh - 110px));
  display: flex; flex-direction: column; background: #fff; color: #161B36; border-radius: 20px; box-shadow: 0 24px 60px rgba(22,27,54,.28); overflow: hidden;
  font: 14.5px/1.45 "Plus Jakarta Sans", system-ui, -apple-system, Arial, sans-serif; opacity: 0; transform: translateY(16px) scale(.98);
  pointer-events: none; transition: opacity .2s ease, transform .2s ease; }
.tk.on { opacity: 1; transform: none; pointer-events: auto; }
.tk-head { background: #161B36; color: #fff; padding: 16px 18px; position: relative; }
.tk-head b { display: block; font-size: 16px; }
.tk-head span { font-size: 13px; color: #C4C7E0; }
.tk-head .tk-x { position: absolute; top: 10px; right: 10px; border: 0; background: none; color: #C4C7E0; font-size: 26px; line-height: 1; cursor: pointer; padding: 4px 8px; }
.tk-body { flex: 1; overflow-y: auto; padding: 14px; display: flex; flex-direction: column; gap: 8px; background: #F7F7FB; }
.tk-msg { max-width: 88%; padding: 10px 13px; border-radius: 16px; background: #fff; border: 1px solid #E6E8F2; align-self: flex-start; white-space: pre-line; }
.tk-msg.me { align-self: flex-end; background: #5B4CE0; color: #fff; border-color: #5B4CE0; }
.tk-chips { display: flex; flex-wrap: wrap; gap: 6px; }
.tk-chips button, .tk-chips a { border: 1px solid #CFCBF7; background: #fff; color: #5B4CE0; border-radius: 999px; padding: 7px 12px; font: 600 13.5px/1.2 inherit;
  font-family: inherit; cursor: pointer; text-decoration: none; }
.tk-chips button:hover, .tk-chips a:hover { background: #EEEBFD; }
.tk-foot { display: flex; gap: 8px; padding: 10px 12px calc(10px + env(safe-area-inset-bottom)); border-top: 1px solid #E6E8F2; background: #fff; }
.tk-foot a, .tk-foot button { flex: 1; text-align: center; border-radius: 12px; padding: 11px 8px; font: 700 14px/1.2 inherit; font-family: inherit; cursor: pointer; text-decoration: none; }
.tk-foot .p { background: #5B4CE0; color: #fff; border: 0; }
.tk-foot .g { background: #fff; color: #161B36; border: 1px solid #D7DAE8; }
.tk-form { background: #fff; border: 1px solid #E6E8F2; border-radius: 16px; padding: 12px; display: grid; gap: 8px; }
.tk-form input, .tk-form textarea, .tk-form select { width: 100%; box-sizing: border-box; padding: 9px 11px; border: 1px solid #D7DAE8; border-radius: 10px; font: inherit; }
.tk-form textarea { min-height: 70px; resize: vertical; }
.tk-form button { border: 0; border-radius: 10px; background: #5B4CE0; color: #fff; padding: 11px; font: 700 14px/1 inherit; font-family: inherit; cursor: pointer; }
.tk-form .tk-err { color: #C0392B; font-size: 13px; }
.tk-form .hp { position: absolute; left: -9999px; }
.tk-form small { color: #6B7090; font-size: 12px; }
@media (max-width: 760px) {
  .tk-btn { bottom: calc(14px + env(safe-area-inset-bottom)); right: 12px; padding: 13px; transition: bottom .25s ease; }
  body:has(.sticky-cta.on) .tk-btn { bottom: calc(86px + env(safe-area-inset-bottom)); }
  .tk-btn .tk-label { display: none; }
  .tk { right: 0; left: 0; bottom: 0; width: auto; max-width: none; height: min(88vh, 640px); border-radius: 20px 20px 0 0; }
  body.tk-open .ckp { display: none; }
}
body.tk-open .ckp { display: none; }
body:has(.ckp.on) .tk-btn, body:has(.ckp.on) .tk-nudge { display: none; }
.tk-days { display: flex; gap: 6px; overflow-x: auto; padding-bottom: 2px; }
.tk-days button { flex: none; border: 1px solid #D7DAE8; background: #fff; border-radius: 12px; padding: 7px 10px; font: 600 13px/1.25 inherit; font-family: inherit; cursor: pointer; text-align: center; color: #161B36; }
.tk-days button b { display: block; font-size: 15px; }
.tk-days button[aria-pressed=true] { background: #161B36; color: #fff; border-color: #161B36; }
.tk-slots { display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; }
.tk-slots button { border: 1px solid #CFCBF7; background: #fff; color: #5B4CE0; border-radius: 10px; padding: 9px 4px; font: 700 13.5px/1 inherit; font-family: inherit; cursor: pointer; }
.tk-slots button:hover { background: #EEEBFD; }
.tk-pick { background: #fff; border: 1px solid #E6E8F2; border-radius: 16px; padding: 12px; display: grid; gap: 10px; }
.tk-pick .tk-tz { font-size: 12px; color: #6B7090; }
.tk-when { background: #EEEBFD; color: #3A2FB0; border-radius: 10px; padding: 8px 10px; font-weight: 700; font-size: 13.5px; }
.tk-nudge { position: fixed; right: 18px; bottom: 80px; z-index: 70; max-width: 260px; background: #fff; color: #161B36; border-radius: 16px 16px 4px 16px;
  box-shadow: 0 12px 36px rgba(22,27,54,.2); padding: 12px 34px 12px 14px; font: 600 14px/1.4 "Plus Jakarta Sans", system-ui, -apple-system, Arial, sans-serif;
  cursor: pointer; opacity: 0; transform: translateY(8px); transition: opacity .3s ease, transform .3s ease; pointer-events: none; }
.tk-nudge.on { opacity: 1; transform: none; pointer-events: auto; }
.tk-nudge span { display: block; color: #5B4CE0; margin-top: 4px; }
.tk-nudge .tk-nx { position: absolute; top: 4px; right: 6px; border: 0; background: none; font-size: 20px; color: #8A8FA8; cursor: pointer; padding: 2px 6px; }
@media (max-width: 760px) { .tk-nudge { right: 12px; bottom: calc(76px + env(safe-area-inset-bottom)); }
  body:has(.sticky-cta.on) .tk-nudge { bottom: calc(148px + env(safe-area-inset-bottom)); } }
body.tk-open .tk-nudge { display: none; }
@media print { .tk, .tk-btn, .tk-nudge { display: none; } }
</style>
<button type="button" class="tk-btn" id="tk-btn" aria-controls="tk" aria-expanded="false">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg>
  <span class="tk-label">Talk to us</span><span class="tk-dot" aria-hidden="true"></span>
</button>
<div class="tk-nudge" id="tk-nudge" role="button" tabindex="0" aria-hidden="true">
  <button type="button" class="tk-nx" id="tk-nx" aria-label="Dismiss">&times;</button>
  See it working for your kind of place in 10 minutes.<span>Book a free demo &rarr;</span>
</div>
<div class="tk" id="tk" role="dialog" aria-label="Talk to us" aria-hidden="true"
  data-action="<?= e(base_path() . '/talk') ?>" data-slots="<?= e(base_path() . '/talk/slots') ?>" data-csrf="<?= e(csrf_token()) ?>"
  data-signup="<?= e(base_path() . '/signup?src=chat') ?>" data-book="<?= $_tk_book ? e(talk_url('chat')) : '' ?>" data-meet="<?= e(meet_mode()) ?>" data-conv="<?= e($_tk_conv) ?>" data-base="<?= e(base_path()) ?>">
  <div class="tk-head">
    <b>Questions? Talk to a person</b>
    <span>The <?= e($_tk_name) ?> team · book a demo or send a message</span>
    <button type="button" class="tk-x" id="tk-x" aria-label="Close">&times;</button>
  </div>
  <div class="tk-body" id="tk-body" aria-live="polite">
    <div class="tk-msg">Hi! Want to see it with your own setup? Book a free 10-minute demo, or start free in a minute (no card). Or ask us anything.</div>
    <div class="tk-chips" id="tk-start">
      <button type="button" data-go="pick">Book a free demo</button>
      <a href="<?= e(base_path() . '/signup?src=chat') ?>">Start free, no card</a>
      <button type="button" data-q="price">How much is it?</button>
      <button type="button" data-q="need">What do I need?</button>
      <button type="button" data-q="setup">Can you set it up for me?</button>
      <button type="button" data-q="safe">Is our data safe?</button>
      <button type="button" data-go="call">Just call me back</button>
      <button type="button" data-go="ask">Ask something else</button>
    </div>
  </div>
  <div class="tk-foot">
    <button type="button" class="p" data-go="pick">Book a demo</button>
    <button type="button" class="g" data-go="ask">Message us</button>
    <?php if ($_tk_phone !== ''): ?><a class="g" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $_tk_phone)) ?>">Call us</a><?php endif; ?>
  </div>
  <template id="tk-a-price"><?= e($_tk_answers['price']) ?></template>
  <template id="tk-a-need"><?= e($_tk_answers['need']) ?></template>
  <template id="tk-a-setup"><?= e($_tk_answers['setup']) ?></template>
  <template id="tk-a-safe"><?= e($_tk_answers['safe']) ?></template>
  <template id="tk-form">
    <form class="tk-form" novalidate>
      <label class="hp" aria-hidden="true">Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
      <input type="hidden" name="kind" value=""><input type="hidden" name="slot" value=""><input type="hidden" name="tz" value="">
      <div class="tk-when" hidden></div>
      <input type="text" name="name" placeholder="Your name" autocomplete="name" maxlength="120" required aria-label="Your name">
      <input type="text" name="company" placeholder="School or business name" autocomplete="organization" maxlength="160" aria-label="School or business name">
      <input type="tel" name="phone" placeholder="Phone" autocomplete="tel" maxlength="40" aria-label="Phone">
      <input type="email" name="email" placeholder="Email" autocomplete="email" maxlength="190" aria-label="Email">
      <select name="time" aria-label="Best time to call">
        <option value="any">Best time to call: any time</option><option value="morning">Morning (9–12)</option>
        <option value="midday">Around noon</option><option value="afternoon">Afternoon (1–5)</option>
      </select>
      <textarea name="message" placeholder="Your question" maxlength="2000" aria-label="Your question"></textarea>
      <div class="tk-err" role="alert"></div>
      <button type="submit">Send</button>
      <small>A real person replies. We never share your details.</small>
    </form>
  </template>
</div>
<script>(function () {
  var box = document.getElementById('tk'), btn = document.getElementById('tk-btn'), body = document.getElementById('tk-body'), nudge = document.getElementById('tk-nudge');
  if (!box || !btn) return;
  var book = box.dataset.book, zoom = box.dataset.meet === 'zoom', tz = '';
  var pickSay = zoom ? 'Great! Choose a day and time for your free demo. We send you a Zoom link.' : 'Great! Choose a day and time for your free demo. We call you then.';
  try { tz = Intl.DateTimeFormat().resolvedOptions().timeZone || ''; } catch (e) {}
  function store(k, v) { try { if (v === undefined) return sessionStorage.getItem(k); sessionStorage.setItem(k, v); } catch (e) { return null; } }
  function open(on) {
    box.classList.toggle('on', on); box.setAttribute('aria-hidden', on ? 'false' : 'true'); btn.setAttribute('aria-expanded', on ? 'true' : 'false');
    document.body.classList.toggle('tk-open', on); store('cio_tk', on ? '1' : '0');
    if (on) hideNudge();
  }
  function down() { body.scrollTop = body.scrollHeight; }
  function say(text, me) { var d = document.createElement('div'); d.className = 'tk-msg' + (me ? ' me' : ''); d.textContent = text; body.appendChild(d); down(); return d; }
  function clean() { body.querySelectorAll('.tk-chips.tk-next, .tk-form, .tk-pick').forEach(function (o) { o.remove(); }); }
  function chips(list) {
    clean();
    var c = document.createElement('div'); c.className = 'tk-chips tk-next';
    list.forEach(function (x) {
      var b; if (x.href) { b = document.createElement('a'); b.href = x.href; if (x.blank) { b.target = '_blank'; b.rel = 'noopener'; } }
      else { b = document.createElement('button'); b.type = 'button'; if (x.q) b.dataset.q = x.q; if (x.go) b.dataset.go = x.go; }
      b.textContent = x.t; c.appendChild(b);
    });
    body.appendChild(c); down();
  }
  function next() { chips([{ t: 'Book a free demo', go: 'pick' }, { t: 'Start free', href: box.dataset.signup }, { t: 'Ask something else', go: 'ask' }]); }
  var fmtDay = { weekday: 'short' }, fmtNum = { month: 'short', day: 'numeric' }, fmtTime = { hour: 'numeric', minute: '2-digit' };
  function pick() {
    if (book) { window.open(book, '_blank', 'noopener'); return; }
    clean();
    var wrap = document.createElement('div'); wrap.className = 'tk-pick'; wrap.textContent = 'Loading open times…'; body.appendChild(wrap); down();
    fetch(box.dataset.slots, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        var days = {}, order = [];
        (d.slots || []).forEach(function (iso) {
          var t = new Date(iso), k = t.toLocaleDateString('en-CA');
          if (!days[k]) { days[k] = []; order.push(k); } days[k].push(t);
        });
        wrap.textContent = '';
        if (!order.length) { wrap.textContent = 'No open times this week. Leave your number and we call you.'; form('call'); return; }
        var dayRow = document.createElement('div'); dayRow.className = 'tk-days';
        var grid = document.createElement('div'); grid.className = 'tk-slots';
        var note = document.createElement('div'); note.className = 'tk-tz'; note.textContent = 'Times are in your time zone' + (tz ? ' (' + tz.replace(/_/g, ' ') + ')' : '') + '. About 10 minutes, by phone.';
        function show(k) {
          dayRow.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.k === k ? 'true' : 'false'); });
          grid.textContent = '';
          days[k].forEach(function (t) {
            var s = document.createElement('button'); s.type = 'button'; s.textContent = t.toLocaleTimeString([], fmtTime);
            s.addEventListener('click', function () {
              var label = t.toLocaleDateString([], { weekday: 'long', month: 'long', day: 'numeric' }) + ' at ' + t.toLocaleTimeString([], fmtTime);
              say(label, true); form('book', t.toISOString().replace(/\.\d{3}Z$/, 'Z'), label);
            });
            grid.appendChild(s);
          });
        }
        order.forEach(function (k) {
          var t = days[k][0], b = document.createElement('button'); b.type = 'button'; b.dataset.k = k;
          b.innerHTML = ''; var w = document.createElement('span'); w.textContent = t.toLocaleDateString([], fmtDay);
          var n = document.createElement('b'); n.textContent = t.toLocaleDateString([], fmtNum); b.appendChild(w); b.appendChild(n);
          b.addEventListener('click', function () { show(k); }); dayRow.appendChild(b);
        });
        wrap.appendChild(dayRow); wrap.appendChild(grid); wrap.appendChild(note); show(order[0]); down();
      })
      .catch(function () { wrap.textContent = 'Could not load the calendar. Leave your number and we call you.'; form('call'); });
  }
  function form(kind, slot, label) {
    body.querySelectorAll('.tk-form, .tk-chips.tk-next').forEach(function (o) { o.remove(); });
    if (kind === 'book') body.querySelectorAll('.tk-pick').forEach(function (o) { o.remove(); });
    var f = document.getElementById('tk-form').content.firstElementChild.cloneNode(true);
    f.kind.value = kind; f.tz.value = tz;
    if (kind === 'book') {
      f.slot.value = slot; var w = f.querySelector('.tk-when'); w.hidden = false; w.textContent = label;
      f.time.remove(); f.message.placeholder = 'Anything we should know? (optional)'; f.email.placeholder = zoom ? 'Email (for the Zoom link)' : 'Email (for the calendar invite)';
      if (zoom) { f.email.required = true; f.phone.placeholder = 'Phone (in case Zoom gives trouble)'; }
      f.querySelector('button[type=submit]').textContent = 'Book my call';
    } else if (kind === 'call') {
      f.message.placeholder = 'Anything we should know? (optional)'; f.email.placeholder = 'Email (optional)'; f.querySelector('button[type=submit]').textContent = 'Call me back';
    } else { f.time.remove(); f.phone.placeholder = 'Phone (optional)'; }
    f.addEventListener('submit', send); body.appendChild(f); down(); f.name.focus();
  }
  function send(ev) {
    ev.preventDefault();
    var f = ev.target, err = f.querySelector('.tk-err'), b = f.querySelector('button[type=submit]'), k = f.kind.value;
    err.textContent = '';
    if (!f.name.value.trim()) { err.textContent = 'Please enter your name.'; return; }
    if (k === 'book' && zoom && !f.email.value.trim()) { err.textContent = 'Please enter your email so we can send you the Zoom link.'; return; }
    if (k !== 'ask' ? f.phone.value.replace(/\D/g, '').length < 7 : !(f.email.value.trim() || f.phone.value.trim())) {
      err.textContent = k !== 'ask' ? 'Please enter a phone number.' : 'Please leave an email or phone so we can answer.'; return; }
    b.disabled = true;
    var data = new FormData(f); data.append('page', location.pathname);
    fetch(box.dataset.action, { method: 'POST', body: data, headers: { 'Accept': 'application/json', 'X-CSRF-Token': box.dataset.csrf }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) { err.textContent = d.error || 'Please try again.'; b.disabled = false; if (d.retaken) { say(d.error); pick(); } return; }
        f.remove(); say(d.message);
        try { if (typeof gtag === 'function') { if (box.dataset.conv) gtag('event', 'conversion', { send_to: box.dataset.conv }); gtag('event', 'generate_lead', { method: 'chat_' + k }); } } catch (e) {}
        if (k !== 'book') chips([{ t: 'Or book a demo now', go: 'pick' }]);
      })
      .catch(function () { err.textContent = 'Could not send. Please check your connection and try again.'; b.disabled = false; });
  }
  box.addEventListener('click', function (ev) {
    var t = ev.target.closest('button[data-q], button[data-go]'); if (!t) return;
    if (t.dataset.q) { say(t.textContent, true); say(document.getElementById('tk-a-' + t.dataset.q).content.textContent); next(); }
    else if (t.dataset.go === 'pick') { say('I\'d like to book a demo', true); if (!book) say(pickSay); pick(); }
    else if (t.dataset.go === 'call') { say('Please call me', true); say('Happy to. Leave your number and the best time, and a person from our team calls you, usually within one business day.'); form('call'); }
    else if (t.dataset.go === 'ask') { say('I have a question', true); say('Sure, type it below. We reply by email or phone, usually the same business day.'); form('ask'); }
  });
  btn.addEventListener('click', function () { open(!box.classList.contains('on')); });
  document.getElementById('tk-x').addEventListener('click', function () { open(false); btn.focus(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && box.classList.contains('on')) open(false); });
  function openPick() { open(true); if (!body.querySelector('.tk-pick')) { say('I\'d like to book a demo', true); if (!book) say(pickSay); pick(); } }
  document.querySelectorAll('a[href$="#talk"], a[href$="#talk-pick"]').forEach(function (a) {
    a.addEventListener('click', function (e) { e.preventDefault(); if (/#talk-pick$/.test(a.getAttribute('href'))) openPick(); else open(true); });
  });
  // A gentle nudge once per visit: after 25 seconds or a third of the way down (before the checklist slide-in at 60%), unless the chat was already opened
  function hideNudge() { nudge.classList.remove('on'); nudge.setAttribute('aria-hidden', 'true'); }
  var nudged = store('cio_tkn') === '1';
  function showNudge() {
    if (nudged || box.classList.contains('on')) return; nudged = true; store('cio_tkn', '1');
    nudge.classList.add('on'); nudge.setAttribute('aria-hidden', 'false'); setTimeout(hideNudge, 15000);
  }
  // After 10 seconds, once per visit: on a computer the chat opens by itself (minimise it with × and it stays closed for the
  // rest of the visit); on a phone, where an open chat would cover the page, the small nudge shows instead.
  // Not on the sign-up, demo and call-back pages, where the visitor is already filling in a form.
  var formPage = /^\/(signup|demo|hello)(\/|$)/.test(location.pathname.replace(box.dataset.base || '', ''));
  var wide = window.matchMedia && window.matchMedia('(min-width: 800px)').matches;
  if (!formPage && store('cio_tka') !== '1' && store('cio_tk') !== '0' && !box.classList.contains('on')) {
    setTimeout(function () {
      if (box.classList.contains('on') || document.querySelector('.ckp.on')) return; // already open, or the checklist card is showing
      store('cio_tka', '1');
      if (wide) open(true); else showNudge();
    }, 10000);
  } else if (!nudged && !formPage) {
    setTimeout(showNudge, 25000);
  }
  nudge.addEventListener('click', function (e) { if (e.target.id === 'tk-nx') { e.stopPropagation(); hideNudge(); return; } openPick(); });
  nudge.addEventListener('keydown', function (e) { if (e.key === 'Enter') openPick(); });
  if (store('cio_tk') === '1') open(true);
  if (location.hash === '#talk-pick') openPick();
})();</script>
