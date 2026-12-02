<?php
// Sign-up in five fields (business, type, name, email, password); everything else is automatic or under "More options".
$main = ['school' => 'School / daycare', 'tutoring' => 'Tutoring center', 'office' => 'Office', 'clinic' => 'Clinic / dental', 'gym' => 'Gym / studio'];
$isMain = isset($main[$old['industry']]);
$days = founding_left() ? FOUNDING_TRIAL_DAYS : trial_length();
$phone = trim((string) setting('outreach_phone', ''));
$suffix = cfg('tenant_url_mode') === 'subdomain' ? '.' . cfg('base_domain') : '';
$prefix = $suffix ? '' : cfg('base_domain') . '/s/';
$moreOpen = isset($errors['slug']) || $old['slug'] !== '' || $old['state'] !== '';
?>
<div class="signup-wrap">
  <div class="card signup-card">
    <h1>Start free</h1>
    <p class="muted"><?= e((string) $days) ?> days free · no card · ready in a minute<?= founding_left() ? ' · founding offer: then 50% off for life' : '' ?></p>
    <form method="post" action="<?= e(base_path() . '/signup') ?>" id="signup-form" novalidate>
      <?= csrf_field() ?><?php if (isset($errors['form'])): ?><div class="flash error" style="margin-bottom:12px"><?= e($errors['form']) ?></div><?php endif; ?><div class="lead-hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div><?php if ($old['src']): ?><input type="hidden" name="src" value="<?= e($old['src']) ?>"><?php endif; ?>
      <div class="field">
        <label for="org_name">Business name</label>
        <input type="text" id="org_name" name="org_name" value="<?= e($old['org_name']) ?>" placeholder="Sunshine Learning Center" required autofocus autocomplete="organization">
        <?php if (isset($errors['org_name'])): ?><div class="err"><?= e($errors['org_name']) ?></div><?php endif; ?>
      </div>

      <div class="field">
        <label>What kind of place?</label>
        <div class="type-pick">
          <?php foreach ($main as $k => $label): ?>
            <label><input type="radio" name="industry" value="<?= e($k) ?>" <?= $old['industry'] === $k ? 'checked' : '' ?>><span><?= icon(industries()[$k]['icon'] ?? 'check', 18) ?> <?= e($label) ?></span></label>
          <?php endforeach; ?>
          <label><input type="radio" name="industry" value="other" id="ind-other" <?= !$isMain ? 'checked' : '' ?>><span><?= icon('plus', 18) ?> Other</span></label>
        </div>
        <select name="industry_other" id="industry_other" class="<?= $isMain ? 'hidden' : '' ?>" aria-label="Type of business">
          <?php foreach (industries() as $k => $i): if (isset($main[$k])) { continue; } ?><option value="<?= e($k) ?>" <?= $old['industry'] === $k ? 'selected' : '' ?>><?= e($i['name']) ?></option><?php endforeach; ?>
        </select>
      </div>

      <div class="grid c2">
        <div class="field">
          <label for="admin_name">Your name</label>
          <input type="text" id="admin_name" name="admin_name" value="<?= e($old['admin_name']) ?>" required autocomplete="name">
          <?php if (isset($errors['admin_name'])): ?><div class="err"><?= e($errors['admin_name']) ?></div><?php endif; ?>
        </div>
        <div class="field">
          <label for="email">Work email</label>
          <input type="email" id="email" name="email" value="<?= e($old['email']) ?>" required autocomplete="email">
          <?php if (isset($errors['email'])): ?><div class="err"><?= e($errors['email']) ?></div><?php endif; ?>
        </div>
      </div>
      <div class="field">
        <label for="password">Choose a password</label>
        <input type="password" id="password" name="password" minlength="10" autocomplete="new-password" required data-pw-min="10" placeholder="10+ characters">
        <?php if (isset($errors['password'])): ?><div class="err"><?= e($errors['password']) ?></div><?php endif; ?>
      </div>

      <details class="more" <?= $moreOpen ? 'open' : '' ?>>
        <summary>More options (optional)</summary>
        <div class="grid c2" style="gap:10px">
          <div class="field"><label for="state">State</label>
            <select id="state" name="state">
              <option value="">Choose later</option>
              <?php foreach (US_STATES as $code => $name): ?><option value="<?= $code ?>" <?= $old['state'] === $code ? 'selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?>
              <option value="XX" <?= $old['state'] === 'XX' ? 'selected' : '' ?>>Outside the US</option>
            </select></div>
          <div class="field"><label for="city">City</label><input type="text" id="city" name="city" value="<?= e($old['city']) ?>" maxlength="40"></div>
        </div>
        <div class="field">
          <label for="slug">Your web address</label>
          <div class="addr-preview" id="addr-preview" data-check="<?= e(base_path() . '/check-address') ?>"><?= icon('globe', 16) ?> <span id="addr-text">We'll make one from your business name.</span></div>
          <button type="button" class="addr-change <?= ($old['slug'] || isset($errors['slug'])) ? 'hidden' : '' ?>" id="addr-edit">Choose my own address →</button>
          <div class="addr-custom <?= ($old['slug'] || isset($errors['slug'])) ? '' : 'hidden' ?>" id="addr-custom">
            <?php if ($prefix): ?><span class="muted"><?= e($prefix) ?></span><?php endif; ?>
            <input type="text" id="slug" name="slug" value="<?= e($old['slug']) ?>" maxlength="30" autocomplete="off" spellcheck="false" placeholder="yourname">
            <?php if ($suffix): ?><span class="muted"><?= e($suffix) ?></span><?php endif; ?>
          </div>
          <?php if (isset($errors['slug'])): ?><div class="err"><?= e($errors['slug']) ?></div><?php endif; ?>
        </div>
        <div class="field"><label for="timezone">Time zone</label>
          <select id="timezone" name="timezone">
            <option value="">Automatic (each device's own time)</option>
            <?php foreach (DateTimeZone::listIdentifiers(DateTimeZone::AMERICA) as $tz): ?><option <?= $old['timezone'] === $tz ? 'selected' : '' ?>><?= e($tz) ?></option><?php endforeach; ?>
          </select></div>
        <input type="hidden" name="plan" value="<?= e($old['plan']) ?>">
        <label class="check"><input type="checkbox" name="demo" value="1" <?= $old['demo'] ? 'checked' : '' ?>> Add sample people so I can try it right away</label>
      </details>

      <button class="btn btn-primary btn-lg btn-block" type="submit">Start my free <?= e((string) $days) ?> days</button>
      <p class="muted small" style="text-align:center;margin-top:10px">No card. You choose a plan only if you keep it.</p>
    </form>
  </div>

  <aside class="card signup-help">
    <h3>Prefer a hand?</h3>
    <p class="muted">A real person sets it up with you, free. Usually 10 minutes.</p>
    <a class="btn btn-ghost btn-block" href="<?= e(talk_url('signup')) ?>"<?= booking_on() ? ' target="_blank" rel="noopener"' : '' ?>><?= icon('clock', 16) ?> <?= booking_on() ? 'Pick a time to talk' : 'Ask us to call you' ?></a>
    <a class="btn btn-ghost btn-block" href="<?= e(base_path() . '/#video') ?>"><?= icon('kiosk', 16) ?> Watch the 40-second demo</a>
    <?php if ($phone !== ''): ?><a class="btn btn-ghost btn-block" href="tel:<?= e(preg_replace('/[^0-9+]/', '', $phone)) ?>"><?= icon('phone', 16) ?> Call or text <?= e($phone) ?></a><?php endif; ?>
    <p class="muted small" style="margin-top:10px">Send us your list in any format and we import it for you.</p>
  </aside>
</div>
