<?php // Footer links to the search landing pages (app/lib/seo_pages.php). ?>
<div class="camp-more">Guides: <?php foreach (SEO_PAGES as $_k => $_x): ?><a href="<?= e(base_path() . '/' . $_k) ?>"><?= e($_x['nav']) ?></a><?php endforeach; ?></div>
