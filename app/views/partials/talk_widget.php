<?php
// "Talk to us" corner chat on the public pages: quick answers to the common questions, a "Pick a time" button (the booking
// link from /super → Settings, or a call-back form until one is set) and a short message form that goes to the sales inbox
// (POST /talk). No third-party script; answers are written here, a person replies to every message.
$_tk_book = booking_on();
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
@media print { .tk, .tk-btn { display: none; } }
</style>
<button type="button" class="tk-btn" id="tk-btn" aria-controls="tk" aria-expanded="false">
  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20l1-4.6A8 8 0 1 1 21 12z"/></svg>
  <span class="tk-label">Talk to us</span><span class="tk-dot" aria-hidden="true"></span>
</button>
<div class="tk" id="tk" role="dialog" aria-label="Talk to us" aria-hidden="true"
  data-action="<?= e(base_path() . '/talk') ?>" data-csrf="<?= e(csrf_token()) ?>" data-signup="<?= e(base_path() . '/signup?src=chat') ?>" data-book="<?= $_tk_book ? e(talk_url('chat')) : '' ?>">
  <div class="tk-head">
    <b>Questions? Talk to a person</b>
    <span>The <?= e($_tk_name) ?> team · usually replies the same business day</span>
    <button type="button" class="tk-x" id="tk-x" aria-label="Close">&times;</button>
  </div>
  <div class="tk-body" id="tk-body" aria-live="polite">
    <div class="tk-msg">Hi! What would you like to know?</div>
    <div class="tk-chips" id="tk-start">
      <button type="button" data-q="price">How much is it?</button>
      <button type="button" data-q="need">What do I need?</button>
      <button type="button" data-q="setup">Can you set it up for me?</button>
      <button type="button" data-q="safe">Is our data safe?</button>
      <button type="button" data-go="time"><?= $_tk_book ? 'Book a time to talk' : 'Have someone call me' ?></button>
      <button type="button" data-go="ask">Ask something else</button>
    </div>
  </div>
  <div class="tk-foot">
    <?php if ($_tk_book): ?>
      <a class="p" href="<?= e(talk_url('chat')) ?>" target="_blank" rel="noopener" data-track="book">Pick a time</a>
    <?php else: ?>
      <button type="button" class="p" data-go="time">Call me back</button>
    <?php endif; ?>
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
      <input type="hidden" name="kind" value="">
      <input type="text" name="name" placeholder="Your name" autocomplete="name" maxlength="120" required aria-label="Your name">
      <input type="text" name="company" placeholder="School or business name" autocomplete="organization" maxlength="160" aria-label="School or business name">
      <input type="email" name="email" placeholder="Email" autocomplete="email" maxlength="190" aria-label="Email">
      <input type="tel" name="phone" placeholder="Phone" autocomplete="tel" maxlength="40" aria-label="Phone">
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
  var box = document.getElementById('tk'), btn = document.getElementById('tk-btn'), body = document.getElementById('tk-body');
  if (!box || !btn) return;
  function open(on) {
    box.classList.toggle('on', on); box.setAttribute('aria-hidden', on ? 'false' : 'true'); btn.setAttribute('aria-expanded', on ? 'true' : 'false');
    document.body.classList.toggle('tk-open', on);
    try { sessionStorage.setItem('cio_tk', on ? '1' : '0'); } catch (e) {}
  }
  function say(text, me) {
    var d = document.createElement('div'); d.className = 'tk-msg' + (me ? ' me' : ''); d.textContent = text; body.appendChild(d);
    body.scrollTop = body.scrollHeight; return d;
  }
  function chips(list) {
    body.querySelectorAll('.tk-chips.tk-next').forEach(function (o) { o.remove(); });
    var c = document.createElement('div'); c.className = 'tk-chips tk-next';
    list.forEach(function (x) {
      var b; if (x.href) { b = document.createElement('a'); b.href = x.href; if (x.blank) { b.target = '_blank'; b.rel = 'noopener'; } }
      else { b = document.createElement('button'); b.type = 'button'; if (x.q) b.dataset.q = x.q; if (x.go) b.dataset.go = x.go; }
      b.textContent = x.t; c.appendChild(b);
    });
    body.appendChild(c); body.scrollTop = body.scrollHeight;
  }
  var book = box.dataset.book;
  function next() {
    chips([book ? { t: 'Book a time to talk', href: book, blank: true } : { t: 'Have someone call me', go: 'time' },
      { t: 'Start free', href: box.dataset.signup }, { t: 'Ask something else', go: 'ask' }]);
  }
  function form(kind) {
    var old = body.querySelector('.tk-form'); if (old) old.remove();
    var f = document.getElementById('tk-form').content.firstElementChild.cloneNode(true);
    f.kind.value = kind;
    if (kind === 'call') { f.message.placeholder = 'Anything we should know? (optional)'; f.email.placeholder = 'Email (optional)'; f.querySelector('button').textContent = 'Call me back'; }
    else { f.time.remove(); f.phone.placeholder = 'Phone (optional)'; }
    f.addEventListener('submit', send); body.appendChild(f); body.scrollTop = body.scrollHeight; f.name.focus();
  }
  function send(ev) {
    ev.preventDefault();
    var f = ev.target, err = f.querySelector('.tk-err'), b = f.querySelector('button[type=submit]');
    err.textContent = '';
    if (!f.name.value.trim()) { err.textContent = 'Please enter your name.'; return; }
    if (f.kind.value === 'call' ? f.phone.value.replace(/\D/g, '').length < 7 : !(f.email.value.trim() || f.phone.value.trim())) {
      err.textContent = f.kind.value === 'call' ? 'Please enter a phone number.' : 'Please leave an email or phone so we can answer.'; return; }
    b.disabled = true;
    var data = new FormData(f); data.append('page', location.pathname);
    fetch(box.dataset.action, { method: 'POST', body: data, headers: { 'Accept': 'application/json', 'X-CSRF-Token': box.dataset.csrf }, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (d) {
        if (!d.ok) { err.textContent = d.error || 'Please try again.'; b.disabled = false; return; }
        f.remove(); say(d.message);
        if (book) chips([{ t: 'Or pick a time now', href: book, blank: true }]);
      })
      .catch(function () { err.textContent = 'Could not send. Please check your connection and try again.'; b.disabled = false; });
  }
  box.addEventListener('click', function (ev) {
    var t = ev.target.closest('button[data-q], button[data-go], a[data-track]'); if (!t) return;
    if (t.dataset.q) {
      say(t.textContent, true); say(document.getElementById('tk-a-' + t.dataset.q).content.textContent); next();
    } else if (t.dataset.go === 'time') {
      if (book) { window.open(book, '_blank', 'noopener'); return; }
      say('Please call me', true); say('Happy to. Leave your number and the best time, and a person from our team calls you, usually within one business day.'); form('call');
    } else if (t.dataset.go === 'ask') {
      say('I have a question', true); say('Sure, type it below. We reply by email or phone, usually the same business day.'); form('ask');
    }
  });
  btn.addEventListener('click', function () { open(!box.classList.contains('on')); });
  document.getElementById('tk-x').addEventListener('click', function () { open(false); btn.focus(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && box.classList.contains('on')) open(false); });
  document.querySelectorAll('a[href$="#talk"]').forEach(function (a) { a.addEventListener('click', function (e) { e.preventDefault(); open(true); }); });
  try { if (sessionStorage.getItem('cio_tk') === '1') open(true); } catch (e) {}
})();</script>
