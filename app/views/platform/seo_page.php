<?php // Search landing page (/clock-in-and-out-app etc.), content in app/lib/seo_pages.php. Uses the homepage look (layouts/home.php). ?>
<?php
$src = substr((lead_source() ? lead_source() . '-' : '') . $key, 0, 40);
$trial = base_path() . '/signup?industry=' . $p['industry'] . '&src=' . $src;
$demo = base_path() . '/demo?src=' . $src;
$shots = $p['shots'];
?>
<div class="wrap">
  <nav class="top" aria-label="Main">
    <a class="logo" href="<?= e(base_path()) ?>/"><span class="logo-mark"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#F2A93B" stroke-width="2.4" stroke-linecap="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/></svg></span><?= e(cfg('app_name')) ?></a>
    <div class="nav-links"><a href="<?= e(base_path()) ?>/#video">Demo video</a><a href="<?= e(base_path()) ?>/#pricing">Pricing</a><a href="<?= e(base_path()) ?>/whats-new">What's new</a></div>
    <div class="nav-cta"><a class="btn btn-ghost nav-talk" href="<?= e(talk_url($key)) ?>"<?= booking_on() ? ' target="_blank" rel="noopener"' : '' ?>>Talk to us</a><a class="btn btn-ghost" href="<?= e(base_path()) ?>/login">Sign in</a><a class="btn btn-primary" href="<?= e($trial) ?>">Start free trial</a></div>
  </nav>

  <header class="seo-hero">
    <span class="eyebrow"><?= e($p['eyebrow']) ?></span>
    <h1><?= e($p['h1']) ?></h1>
    <p class="lead"><?= e($p['lead']) ?></p>
    <div class="hero-cta" style="justify-content:center"><a class="btn btn-primary" href="<?= e($trial) ?>">Start free, no card</a><a class="btn btn-ghost" href="<?= e($demo) ?>">Book a demo</a></div>
    <div class="checks"><span><?= founding_left() ? FOUNDING_TRIAL_DAYS : trial_length() ?> days free</span><span>We set it up for you</span><span>Any tablet or phone</span></div>
  </header>

  <section class="block">
    <div class="seo-shots">
      <?php foreach ($shots as [$file, $alt, $cap]): $_sz = @getimagesize(PUBLIC_DIR . '/assets/img/shots/' . $file) ?: [1280, 800]; ?>
        <figure><img src="<?= e(asset('img/shots/' . $file)) ?>" alt="<?= e($alt) ?>" width="<?= (int) $_sz[0] ?>" height="<?= (int) $_sz[1] ?>" loading="lazy" decoding="async"><figcaption><?= e($cap) ?></figcaption></figure>
      <?php endforeach; ?>
    </div>
  </section>

  <article class="block seo-body">
    <?php foreach ($p['sections'] as $n => [$h, $paras]): ?>
      <section><h2><?= e($h) ?></h2><?php foreach ($paras as $t): ?><p><?= e($t) ?></p><?php endforeach; ?></section>
      <?php if ($n === 2): ?><div class="hero-cta" style="justify-content:center"><a class="btn btn-primary" href="<?= e($trial) ?>">Start free, no card</a><a class="btn btn-ghost" href="<?= e($demo) ?>">Book a demo</a></div><?php endif; ?>
    <?php endforeach; ?>
  </article>

  <section class="final">
    <h2>Try it at your own front door.</h2>
    <p>Start free in a minute, or book a free 10-minute demo and we'll show it for your kind of place.</p>
    <div class="hero-cta" style="justify-content:center"><a class="btn btn-primary" href="<?= e($trial) ?>">Start free trial</a><a class="btn btn-ghost" href="<?= e($demo) ?>">Book a demo</a></div>
  </section>
  <footer>
    <div class="camp-more">Solutions: <?php foreach (CAMPAIGNS as $k => $x): ?><a href="<?= e(base_path() . '/for/' . $k) ?>"><?= e($x['nav']) ?></a><?php endforeach; ?></div>
    <?php require APP_DIR . '/views/partials/seo_links.php'; ?>
    © <?= date('Y') ?> <?= e(cfg('app_name')) ?> · <a href="<?= e(base_path()) ?>/">Home</a> · <a href="<?= e(base_path()) ?>/login">Sign in to your space</a>
  </footer>
</div>
