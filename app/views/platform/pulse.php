<?php
// Private dashboard (/pulse?k=…): read-only, one page, made for a phone. No scripts; refreshes itself every 5 minutes.
$c = $d['customers'];
$o = $d['outreach'];
$w = $d['web'];
$tile = fn($n, $label, $cls = '') => '<div class="t ' . $cls . '"><b>' . e((string) $n) . '</b><span>' . e($label) . '</span></div>';
$what = ['clicked' => ['Clicked', 'c'], 'replied' => ['Replied', 'r'], 'demo' => ['Call-back / demo', 'r'], 'signed_up' => ['Signed up', 'g']];
$ago = function ($utc) {
    $s = time() - (int) strtotime((string) $utc . ' UTC');
    return $s < 3600 ? max(1, intdiv($s, 60)) . ' min ago' : ($s < 86400 ? intdiv($s, 3600) . ' h ago' : intdiv($s, 86400) . ' d ago');
};
$health = ['ok' => '●', 'info' => '●', 'warn' => '▲', 'down' => '✕'];
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta http-equiv="refresh" content="300">
<meta name="theme-color" content="#161B36">
<link rel="icon" href="<?= asset('img/favicon.svg') ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= asset('img/apple-touch-icon.png') ?>">
<title><?= e(cfg('app_name')) ?> pulse</title>
<style>
:root { --ink: #161B36; --muted: #6B7090; --line: #E6E8F2; --brand: #5B4CE0; --good: #0E8A66; --warn: #B66A00; --bad: #C0392B; }
* { box-sizing: border-box; }
body { margin: 0; font: 15px/1.45 system-ui, -apple-system, "Segoe UI", Arial, sans-serif; color: var(--ink); background: #F4F5FA; }
header { background: var(--ink); color: #fff; padding: 14px 16px; display: flex; justify-content: space-between; align-items: baseline; gap: 10px; flex-wrap: wrap; }
header b { font-size: 18px; } header span { color: #C4C7E0; font-size: 13px; }
main { max-width: 1100px; margin: 0 auto; padding: 14px; display: grid; gap: 14px; }
section { background: #fff; border: 1px solid var(--line); border-radius: 16px; padding: 14px; }
h2 { font-size: 15px; margin: 0 0 10px; text-transform: uppercase; letter-spacing: .04em; color: var(--muted); }
.tiles { display: grid; grid-template-columns: repeat(auto-fill, minmax(118px, 1fr)); gap: 8px; }
.t { border: 1px solid var(--line); border-radius: 12px; padding: 9px 11px; }
.t b { display: block; font-size: 22px; } .t span { font-size: 12px; color: var(--muted); }
.t.g b { color: var(--good); } .t.w b { color: var(--warn); } .t.r b { color: var(--brand); }
.people { display: grid; gap: 8px; }
.p { border: 1px solid var(--line); border-radius: 12px; padding: 10px 12px; display: grid; gap: 2px; }
.p .top { display: flex; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
.tag { font-size: 12px; font-weight: 700; border-radius: 999px; padding: 1px 8px; background: #EEF0F7; white-space: nowrap; }
.tag.r { background: #EEEBFD; color: var(--brand); } .tag.g { background: #E3F7F0; color: var(--good); } .tag.c { background: #FFF6E5; color: var(--warn); }
.p a { color: var(--brand); font-weight: 600; text-decoration: none; }
.muted { color: var(--muted); } .small { font-size: 13px; }
.note { white-space: pre-wrap; font-size: 14px; background: #F7F7FB; border-radius: 10px; padding: 10px; }
.h { display: flex; gap: 8px; padding: 6px 0; border-bottom: 1px solid #F0F1F6; font-size: 14px; }
.h:last-child { border: 0; } .h .s { width: 16px; text-align: center; }
.ok, .info { color: var(--good); } .warn { color: var(--warn); } .down { color: var(--bad); }
table { width: 100%; border-collapse: collapse; font-size: 14px; } td { padding: 4px 0; border-bottom: 1px solid #F0F1F6; } td.n { text-align: right; }
</style>
</head>
<body>
<header><b><?= e(cfg('app_name')) ?> pulse</b><span>Updated <?= e($d['generated']) ?> · refreshes every 5 min</span></header>
<main>
  <section>
    <h2>Customers</h2>
    <div class="tiles">
      <?= $tile($c['paying'], 'paying', $c['paying'] ? 'g' : '') ?><?= $tile($c['trials'], 'on free trial', 'r') ?><?= $tile($c['free'], 'on the Free plan') ?>
      <?= $tile($c['signups_7d'], 'sign-ups, 7 days') ?><?= $tile($c['signups_30d'], 'sign-ups, 30 days') ?><?= $tile($c['founding_left'], 'founding places left') ?>
    </div>
  </section>

  <section>
    <h2>Call today (last 14 days)</h2>
    <?php if (!$d['people']): ?><p class="muted">Nobody has clicked or replied yet in the last 14 days.</p><?php endif; ?>
    <div class="people">
      <?php foreach ($d['people'] as $p): [$label, $cls] = $what[$p['what']] ?? [$p['what'], '']; ?>
        <div class="p">
          <div class="top"><b><?= e($p['org']) ?></b><span class="tag <?= e($cls) ?>"><?= e($label) ?> · <?= e($ago($p['at'])) ?></span></div>
          <div class="small muted"><?= e(trim(($p['first_name'] ? $p['first_name'] . ' · ' : '') . ($p['city'] ? $p['city'] . ', ' : '') . $p['state'] . ' · ' . $p['kind'], ' ·,')) ?></div>
          <div><?php if ($p['phone']): ?><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $p['phone'])) ?>"><?= e($p['phone']) ?></a> · <?php endif; ?><a href="mailto:<?= e($p['email']) ?>"><?= e($p['email']) ?></a> · <a href="<?= e(base_path() . '/super/followup?email=' . rawurlencode((string) $p['email'])) ?>">Send info after the call</a></div>
          <?php if ($p['reply']): ?><div class="small"><?= e($p['reply']) ?></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <section>
    <h2>Outreach</h2>
    <div class="tiles">
      <?= $tile($o['sent_today'] . ' / ' . $o['daily_cap'], 'emails today / daily limit') ?><?= $tile($o['sent_7d'], 'emails, 7 days') ?>
      <?= $tile($o['clicked_7d'], 'clicked, 7 days', $o['clicked_7d'] ? 'r' : '') ?><?= $tile($o['replied_7d'], 'replied, 7 days', $o['replied_7d'] ? 'g' : '') ?>
      <?= $tile($o['callbacks_7d'], 'call-back requests, 7 days', $o['callbacks_7d'] ? 'g' : '') ?>
      <?= $tile($o['bounced_7d'], 'bounced, 7 days', $o['bounced_7d'] ? 'w' : '') ?><?= $tile($o['unsub_7d'], 'unsubscribed, 7 days') ?>
      <?= $tile($o['queue_new'], 'waiting for a first email', $o['queue_new'] > 300 ? 'w' : '') ?><?= $tile($o['queue_priority'], 'of them sent first') ?>
      <?= $tile($o['in_sequence'], 'in follow-up') ?><?= $tile($o['added_7d'], 'new prospects, 7 days') ?><?= $tile($o['from_directory_7d'], 'from the directory, 7 days') ?>
    </div>
  </section>

  <section>
    <h2>Website (7 days)</h2>
    <div class="tiles">
      <?= $tile($w['visits'], 'visits') ?><?= $tile($w['demos'], 'demo / call-back requests', $w['demos'] ? 'g' : '') ?><?= $tile($w['signups'], 'sign-ups', $w['signups'] ? 'g' : '') ?><?= $tile($w['subscribers'], 'checklist sign-ups') ?>
    </div>
    <?php if ($w['top_sources']): ?><table style="margin-top:10px"><?php foreach ($w['top_sources'] as $src => $s): ?><tr><td><?= e($src) ?></td><td class="n"><?= e((string) $s['visits']) ?> visits</td></tr><?php endforeach; ?></table><?php endif; ?>
  </section>

  <?php if ($d['review']['note'] !== ''): ?>
  <section>
    <h2>Last nightly sales review</h2>
    <div class="note"><?= e($d['review']['note']) ?></div>
  </section>
  <?php endif; ?>

  <section>
    <h2>System</h2>
    <?php foreach ($d['health'] as $h): ?>
      <div class="h"><span class="s <?= e($h['state']) ?>"><?= e($health[$h['state']] ?? '●') ?></span><div><b><?= e($h['name']) ?></b><div class="small muted"><?= e($h['detail'] ?: $h['public']) ?></div></div></div>
    <?php endforeach; ?>
  </section>
  <p class="muted small" style="text-align:center">Private link: don't share it. Replace it in /super → Settings → Private dashboard.</p>
</main>
</body>
</html>
