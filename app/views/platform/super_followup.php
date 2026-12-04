<?php
// /super/followup: the "thanks for your call" email (see super_followup() and followup_email()).
$from = (string) (mail_config('outreach')['from_email'] ?? '');
?>
<div class="stack" style="margin-bottom:60px">
  <div class="card">
    <div class="card-head">
      <h2><?= icon('mail') ?> After a call: send the info</h2>
      <a class="btn btn-ghost btn-sm" href="<?= e(base_path() . '/super/prospects') ?>">Prospects</a>
    </div>
    <p class="muted">For people you just phoned. They get a short thank-you with what <?= e(cfg('app_name')) ?> does, the two 40-second videos, prices, a link to pick a time and your signature.
      It goes from your outreach mailbox<?= $from !== '' ? ' (' . e($from) . ')' : '' ?>, a copy lands in its Sent folder, and they stop getting automatic outreach emails.
      Clicks on the links show up in Prospects and on your private dashboard.</p>
  </div>
  <div class="grid c2" style="align-items:start">
    <form class="card" method="post" action="<?= e(base_path() . '/super/followup') ?>">
      <?= csrf_field() ?>
      <div class="field"><label>How did the call go?</label>
        <label class="check"><input type="radio" name="outcome" value="info" <?= $o['outcome'] === 'info' ? 'checked' : '' ?>> <span><b>Interested, or asked me to send info</b></span></label>
        <label class="check"><input type="radio" name="outcome" value="later" <?= $o['outcome'] === 'later' ? 'checked' : '' ?>> <span><b>Not interested right now</b>: short, polite, door left open</span></label>
      </div>
      <div class="grid c2">
        <div class="field"><label for="f-email">Their email</label><input type="email" id="f-email" name="email" value="<?= e($o['email']) ?>" required placeholder="director@school.org"></div>
        <div class="field"><label for="f-first">First name</label><input type="text" id="f-first" name="first_name" value="<?= e($o['first_name']) ?>" placeholder="Maria"></div>
      </div>
      <div class="grid c2">
        <div class="field"><label for="f-org">Organization</label><input type="text" id="f-org" name="org" value="<?= e($o['org']) ?>" placeholder="Sunshine Learning Center"></div>
        <div class="field"><label for="f-kind">Type</label><select id="f-kind" name="kind"><?php foreach (PROSPECT_KINDS as $k => $l): ?><option value="<?= e($k) ?>" <?= $o['kind'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="field"><label for="f-note">A personal line (optional)</label>
        <textarea id="f-note" name="note" rows="3" placeholder="e.g. You mentioned pickups get busy at 5:30, so the pickup video is the one to watch."><?= e($o['note']) ?></textarea></div>
      <div class="field"><label>Include</label>
        <label class="check"><input type="checkbox" name="videos" value="1" <?= $o['videos'] ? 'checked' : '' ?>> The two demo videos</label>
        <label class="check"><input type="checkbox" name="pricing" value="1" <?= $o['pricing'] ? 'checked' : '' ?>> Prices</label>
        <label class="check"><input type="checkbox" name="offer" value="1" <?= $o['offer'] ? 'checked' : '' ?>> Founding offer<?= founding_left() ? '' : ' (no places left: not shown)' ?></label>
        <label class="check"><input type="checkbox" name="pick" value="1" <?= $o['pick'] ? 'checked' : '' ?>> "Pick a time" link (they choose from your open times)</label>
        <label class="check"><input type="checkbox" name="trial" value="1" <?= $o['trial'] ? 'checked' : '' ?>> "Start free" link</label>
      </div>
      <div class="field"><label for="f-title">Your title in the signature (optional)</label><input type="text" id="f-title" name="title" value="<?= e($o['title']) ?>" placeholder="Founder"></div>
      <p class="muted small">Signature name and phone come from /super → Prospects (Your name, Phone).</p>
      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <button class="btn btn-ghost" name="do" value="preview"><?= icon('search') ?> Update preview</button>
        <button class="btn btn-primary" name="do" value="send" data-confirm="Send this email now?"><?= icon('mail') ?> Send</button>
      </div>
    </form>
    <div class="card">
      <h3 style="margin-top:0">Preview</h3>
      <p class="muted small" style="margin:0 0 8px"><b>Subject:</b> <?= e($subject) ?></p>
      <iframe title="Email preview" sandbox srcdoc="<?= e($html) ?>" style="width:100%;height:900px;border:1px solid var(--line, #E6E8F2);border-radius:12px;background:#fff"></iframe>
    </div>
  </div>
</div>
