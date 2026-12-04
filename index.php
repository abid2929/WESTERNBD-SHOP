<?php
declare(strict_types=1);
require __DIR__ . '/inc/core.php';
require __DIR__ . '/inc/layout.php';
start_session();

$route = trim((string)($_GET['route'] ?? ''), '/');
if ($route === '' && !empty($_SERVER['PATH_INFO'])) $route = trim($_SERVER['PATH_INFO'], '/');
$parts = $route === '' ? [] : explode('/', $route);
$page = $parts[0] ?? '';

function json_out($d, int $code = 200): never { http_response_code($code); header('Content-Type: application/json; charset=utf-8'); echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); exit; }
function not_found(): never {
    http_response_code(404); page_head('Page not found'); site_header();
    echo '<section class="wrap empty"><h1>Page not found</h1><p>The page you are looking for is not here.</p><a class="btn btn-dark" href="' . url() . '">Back to home</a></section>';
    site_footer(); exit;
}
function section_head(string $title, string $link = '', string $linkText = ''): string {
    return '<div class="sh"><h2 class="' . trim(bnc($title)) . '">' . e($title) . '</h2>' . ($link !== '' ? '<a class="sh-a" href="' . e($link) . '">' . e($linkText !== '' ? $linkText : S('view_all_text')) . icon('arrow', 15) . '</a>' : '') . '</div>';
}
function slide_link(string $l): string { return preg_match('~^https?://~', $l) ? $l : url(ltrim($l, '/')); }

switch ($page) {

case 'robots.txt':
    header('Content-Type: text/plain'); echo "User-agent: *\nDisallow: /admin/\nDisallow: /checkout\nDisallow: /cart\nSitemap: " . full_url('sitemap.xml') . "\n"; exit;

case 'sitemap.xml':
    header('Content-Type: application/xml; charset=utf-8');
    echo '<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    echo '<url><loc>' . e(full_url()) . '</loc></url>';
    foreach (categories() as $c) echo '<url><loc>' . e(full_url('shop?' . ((int)$c['parent_id'] ? 'cat=' : 'dept=') . $c['slug'])) . '</loc></url>';
    foreach (db()->query("SELECT slug FROM products WHERE active=1") as $p) echo '<url><loc>' . e(full_url('p/' . $p['slug'])) . '</loc></url>';
    echo '</urlset>'; exit;

// ---------- small JSON endpoints used by the storefront script ----------
case 'api':
    $a = $parts[1] ?? '';
    if ($a === 'search') {
        $q = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($q) < 2) json_out([]);
        $rows = products_where('p.name LIKE ? OR c.name LIKE ?', ["%$q%", "%$q%"], 'p.sort, p.id DESC', 6);
        json_out(array_map(fn($p) => ['name' => $p['name'], 'url' => url('p/' . $p['slug']), 'img' => img_s(pimages($p)[0] ?? ''), 'price' => tk($p['price']), 'cat' => $p['cat_name']], $rows));
    }
    if ($a === 'products') {
        $ids = array_slice(array_filter(array_map('intval', explode(',', (string)($_GET['ids'] ?? '')))), 0, 60);
        if (!$ids) json_out([]);
        $rows = products_where('p.id IN (' . implode(',', $ids) . ')');
        $out = []; foreach ($rows as $p) $out[] = ['id' => (int)$p['id'], 'html' => product_card($p), 'price' => (int)$p['price'], 'stock' => (int)$p['stock'], 'free' => (int)$p['free_delivery']];
        json_out($out);
    }
    if ($a === 'subscribe' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $c = trim((string)($_POST['contact'] ?? ''));
        if (mb_strlen($c) < 5 || mb_strlen($c) > 120) json_out(['ok' => false, 'msg' => 'Please enter a valid email or phone number.']);
        db()->prepare("INSERT OR IGNORE INTO subscribers(contact,created) VALUES(?,?)")->execute([$c, time()]);
        json_out(['ok' => true, 'msg' => 'Thank you! You are subscribed.']);
    }
    json_out(['error' => 'not found'], 404);

// ---------- HOME ----------
case '':
    page_head();
    site_header('home');
    $hero = db()->query("SELECT * FROM slides WHERE type='hero' AND active=1 ORDER BY sort, id")->fetchAll();
    $banners = db()->query("SELECT * FROM slides WHERE type='banner' AND active=1 ORDER BY sort, id")->fetchAll();
    ?>
<section class="hero" aria-label="Offers">
  <div class="hero-clip"><div class="hero-track" data-hero>
    <?php foreach ($hero as $i => $s): ?>
    <a class="hs<?= $i < 2 ? ' in' : '' ?>" href="<?= e(slide_link($s['link'])) ?>">
      <img src="<?= e(img($s['image'])) ?>" srcset="<?= e(img_s($s['image'])) ?> 700w, <?= e(img($s['image'])) ?> 1400w" sizes="(max-width: 760px) 100vw, 50vw" alt="<?= e($s['big']) ?>" width="1400" height="1050" <?= $i < 2 ? 'fetchpriority="high"' : 'loading="lazy"' ?>>
      <span class="hs-t">
        <?php if ($s['small'] !== ''): ?><em><?= e($s['small']) ?></em><?php endif; ?>
        <strong class="<?= trim(bnc($s['big'])) ?>"><?= e($s['big']) ?></strong>
        <?php if ($s['sub'] !== ''): ?><small><?= e($s['sub']) ?></small><?php endif; ?>
        <?php if ($s['btn'] !== ''): ?><span class="hs-btn"><?= e($s['btn']) ?> <?= icon('arrow', 16) ?></span><?php endif; ?>
      </span>
    </a>
    <?php endforeach; ?>
  </div></div>
  <?php if (count($hero) > 2): ?>
  <div class="hero-nav wrap"><button class="arr" data-hero-prev aria-label="Previous"><?= icon('left', 20) ?></button><div class="dots" data-hero-dots></div><button class="arr" data-hero-next aria-label="Next"><?= icon('right', 20) ?></button></div>
  <?php endif; ?>
</section>

<?php if (S('strip_on') === '1'): ?>
<section class="strip" aria-label="Why shop with us">
  <div class="wrap strip-in">
    <?php foreach ([['truck', 'strip1'], ['cash', 'strip2'], ['refresh', 'strip3'], ['shield', 'strip4']] as [$ic, $k]): if (S($k) === '') continue; ?>
    <div class="st"><span class="st-i"><?= icon($ic, 20) ?></span><span><?= e(S($k)) ?></span></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif;
    $tree = array_values(array_filter(tree(), fn($d) => $d['kids']));
?>
<section class="sec wrap reveal">
  <div class="sh sh-c"><p class="sh-k">Shop by category</p><h2>FIND YOUR STYLE</h2></div>
  <div class="rail" data-rail><div class="rail-in cgs">
    <?php foreach ($tree as $d): ?>
    <a class="cg" href="<?= url('shop?dept=' . $d['slug']) ?>"><img src="<?= e(img_s($d['image'])) ?>" alt="<?= e($d['name']) ?>" loading="lazy" width="600" height="800"><span class="cg-t"><b><?= e($d['name']) ?></b><span>Shop now <?= icon('arrow', 14) ?></span></span></a>
    <?php endforeach; ?>
  </div><button class="arr arr-l" data-rail-prev aria-label="Previous"><?= icon('left', 20) ?></button><button class="arr arr-r" data-rail-next aria-label="Next"><?= icon('right', 20) ?></button></div>
</section>
<?php
    $new = products_where('p.new_arrival=1', [], 'p.created DESC, p.id DESC', 12);
    $shown = array_map(fn($p) => (int)$p['id'], $new);
    if ($new): ?>
<section class="sec wrap reveal">
  <div class="sh sh-c"><p class="sh-k">Just landed</p><h2 class="<?= trim(bnc(S('new_arrivals_title'))) ?>"><?= e(S('new_arrivals_title')) ?></h2><a class="sh-a" href="<?= url('shop?sort=new') ?>"><?= e(S('view_all_text')) ?><?= icon('arrow', 15) ?></a></div>
  <div class="rail" data-rail><div class="rail-in"><?php foreach ($new as $i => $p) echo product_card($p, $i < 4 ? 'eager' : 'lazy'); ?></div>
  <button class="arr arr-l" data-rail-prev aria-label="Previous"><?= icon('left', 20) ?></button><button class="arr arr-r" data-rail-next aria-label="Next"><?= icon('right', 20) ?></button></div>
</section>
<?php endif;
    // One lookbook section per category: big photo on one side, its products on the other. Banners in between.
    $bi = 0; $n = 0;
    foreach ($tree as $d):
        if (!$d['on_home']) continue;
        $kidIds = array_map(fn($k) => (int)$k['id'], $d['kids']);
        $rows = products_where('p.cat_id IN (' . implode(',', $kidIds) . ')' . ($shown ? ' AND p.id NOT IN (' . implode(',', $shown) . ')' : ''), [], 'p.sort, p.id DESC', 6);
        if (!$rows) continue;
        foreach ($rows as $r) $shown[] = (int)$r['id'];
        $cover = $d['cover'] ?? '' ?: $d['image']; $n++; ?>
<section class="lb<?= $n % 2 === 0 ? ' lb-r' : '' ?> reveal">
  <a class="lb-hero" href="<?= url('shop?dept=' . $d['slug']) ?>">
    <img src="<?= e(img($cover)) ?>" srcset="<?= e(img_s($cover)) ?> 820w, <?= e(img($cover)) ?> 1700w" sizes="(max-width: 900px) 100vw, 50vw" alt="<?= e($d['name']) ?>" loading="lazy" width="1200" height="1500">
    <span class="lb-t"><em>Collection</em><strong><?= e($d['name']) ?></strong><span class="hs-btn">Explore All <?= icon('arrow', 16) ?></span></span>
  </a>
  <div class="lb-side">
    <div class="lb-chips"><?php foreach ($d['kids'] as $k): ?><a href="<?= url('shop?cat=' . $k['slug']) ?>"><?= e($k['name']) ?></a><?php endforeach; ?></div>
    <div class="lb-grid"><?php foreach ($rows as $p) echo product_card($p); ?></div>
    <a class="lb-all" href="<?= url('shop?dept=' . $d['slug']) ?>">View all <?= e($d['name']) ?> <?= icon('arrow', 15) ?></a>
  </div>
</section>
<?php   if (in_array($n, [2, 5], true) && isset($banners[$bi])): $b = $banners[$bi++]; ?>
<section class="reveal">
  <a class="promo" href="<?= e(slide_link($b['link'])) ?>">
    <img src="<?= e(img($b['image'])) ?>" srcset="<?= e(img_s($b['image'])) ?> 820w, <?= e(img($b['image'])) ?> 1700w" sizes="100vw" alt="<?= e($b['big']) ?>" loading="lazy" width="1700" height="700">
    <span class="promo-t wrap"><?php if ($b['small'] !== ''): ?><em><?= e($b['small']) ?></em><?php endif; ?><strong class="<?= trim(bnc($b['big'])) ?>"><?= e($b['big']) ?></strong><?php if ($b['sub'] !== ''): ?><small><?= e($b['sub']) ?></small><?php endif; ?><?php if ($b['btn'] !== ''): ?><span class="hs-btn"><?= e($b['btn']) ?> <?= icon('arrow', 16) ?></span><?php endif; ?></span>
  </a>
</section>
<?php   endif;
    endforeach;
    while (isset($banners[$bi])): $b = $banners[$bi++]; ?>
<section class="reveal">
  <a class="promo" href="<?= e(slide_link($b['link'])) ?>"><img src="<?= e(img($b['image'])) ?>" alt="<?= e($b['big']) ?>" loading="lazy" width="1700" height="700"><span class="promo-t wrap"><?php if ($b['small'] !== ''): ?><em><?= e($b['small']) ?></em><?php endif; ?><strong class="<?= trim(bnc($b['big'])) ?>"><?= e($b['big']) ?></strong><?php if ($b['sub'] !== ''): ?><small><?= e($b['sub']) ?></small><?php endif; ?><?php if ($b['btn'] !== ''): ?><span class="hs-btn"><?= e($b['btn']) ?> <?= icon('arrow', 16) ?></span><?php endif; ?></span></a>
</section>
<?php endwhile;
    site_footer();
    break;

// ---------- LISTING with filters ----------
case 'shop':
    $tree = tree();
    $dept = (string)($_GET['dept'] ?? ''); $cat = (string)($_GET['cat'] ?? '');
    $q = trim((string)($_GET['q'] ?? '')); $sort = (string)($_GET['sort'] ?? '');
    $sale = !empty($_GET['sale']);
    $min = (int)($_GET['min'] ?? 0); $max = (int)($_GET['max'] ?? 0);
    $sizes = array_values(array_filter((array)($_GET['size'] ?? []), 'is_string'));
    $w = ['1']; $a = [];
    $title = 'All Products'; $curD = null; $curC = null; $active = '';
    if ($cat !== '') {
        foreach ($tree as $d) foreach ($d['kids'] as $k) if ($k['slug'] === $cat) { $curC = $k; $curD = $d; }
        if (!$curC) not_found();
        $w[] = 'p.cat_id=?'; $a[] = $curC['id']; $title = $curC['name']; $active = 'd-' . $curD['slug'];
    } elseif ($dept !== '') {
        foreach ($tree as $d) if ($d['slug'] === $dept) $curD = $d;
        if (!$curD) not_found();
        $ids = array_map(fn($k) => (int)$k['id'], $curD['kids']); $ids[] = (int)$curD['id'];
        $w[] = 'p.cat_id IN (' . implode(',', $ids) . ')'; $title = $curD['name']; $active = 'd-' . $curD['slug'];
    }
    if ($q !== '') { $w[] = '(p.name LIKE ? OR c.name LIKE ? OR p.colors LIKE ?)'; array_push($a, "%$q%", "%$q%", "%$q%"); $title = 'Search: ' . $q; }
    if ($sale) { $w[] = 'p.mrp > p.price'; $title = $curC || $curD ? $title . ' Sale' : 'Sale'; $active = $active ?: 'sale'; }
    if ($sort === 'new' && !$curC && !$curD && $q === '') { $title = 'New Arrivals'; $active = 'new'; }
    $base_w = implode(' AND ', $w); $base_a = $a;
    // price bounds before price/size filters
    $bounds = db()->prepare("SELECT MIN(p.price) mn, MAX(p.price) mx FROM products p LEFT JOIN categories c ON c.id=p.cat_id WHERE p.active=1 AND $base_w"); $bounds->execute($base_a); $bd = $bounds->fetch();
    // sizes available
    $szs = []; $st = db()->prepare("SELECT p.sizes FROM products p LEFT JOIN categories c ON c.id=p.cat_id WHERE p.active=1 AND $base_w"); $st->execute($base_a);
    foreach ($st as $r) foreach (explode(',', (string)$r['sizes']) as $s) { $s = trim($s); if ($s !== '') $szs[$s] = ($szs[$s] ?? 0) + 1; }
    $order_sz = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL']; uksort($szs, function ($x, $y) use ($order_sz) { $x = (string)$x; $y = (string)$y; $ix = array_search($x, $order_sz, true); $iy = array_search($y, $order_sz, true); if ($ix !== false && $iy !== false) return $ix <=> $iy; if ($ix !== false) return -1; if ($iy !== false) return 1; return strnatcmp($x, $y); });
    if ($min > 0) { $w[] = 'p.price >= ?'; $a[] = $min; }
    if ($max > 0) { $w[] = 'p.price <= ?'; $a[] = $max; }
    if ($sizes) { $sw = []; foreach ($sizes as $s) { $sw[] = "(',' || REPLACE(p.sizes,' ','') || ',') LIKE ?"; $a[] = '%,' . str_replace(' ', '', $s) . ',%'; } $w[] = '(' . implode(' OR ', $sw) . ')'; }
    $orders = ['' => 'p.sort, p.id DESC', 'new' => 'p.created DESC, p.id DESC', 'low' => 'p.price ASC', 'high' => 'p.price DESC', 'off' => '(CASE WHEN p.mrp>p.price THEN (p.mrp-p.price)*1.0/p.mrp ELSE 0 END) DESC'];
    $ob = $orders[$sort] ?? $orders[''];
    $where = implode(' AND ', $w);
    $cnt = db()->prepare("SELECT COUNT(*) FROM products p LEFT JOIN categories c ON c.id=p.cat_id WHERE p.active=1 AND (c.active=1 OR c.id IS NULL) AND $where"); $cnt->execute($a); $total = (int)$cnt->fetchColumn();
    $per = 24; $pg = max(1, (int)($_GET['page'] ?? 1)); $pages = max(1, (int)ceil($total / $per)); $pg = min($pg, $pages);
    $rows = products_where($where, $a, $ob, $per, ($pg - 1) * $per);
    $qs = function (array $chg) { $g = array_merge($_GET, $chg); unset($g['route']); foreach ($g as $k => $v) if ($v === null || $v === '' || $v === []) unset($g[$k]); return url('shop' . ($g ? '?' . http_build_query($g) : '')); };
    page_head($title, $curC ? 'Buy ' . $curC['name'] . ' online in Bangladesh. ' . S('meta_desc') : '', $curC['image'] ?? '');
    site_header($active);
    $banner = $curC['image'] ?? ($curD['image'] ?? '');
    ?>
<section class="lh">
  <div class="wrap">
    <nav class="bc" aria-label="Breadcrumb"><a href="<?= url() ?>">Home</a><?php if ($curD): ?><span>/</span><a href="<?= url('shop?dept=' . $curD['slug']) ?>"><?= e($curD['name']) ?></a><?php endif; ?><?php if ($curC): ?><span>/</span><b><?= e($curC['name']) ?></b><?php endif; ?></nav>
    <h1><?= e($title) ?></h1>
    <?php if ($curD && $curD['kids']): ?>
    <div class="chips" data-rail>
      <a class="chip<?= !$curC ? ' on' : '' ?>" href="<?= url('shop?dept=' . $curD['slug']) ?>">All</a>
      <?php foreach ($curD['kids'] as $k): ?><a class="chip<?= $curC && $curC['id'] === $k['id'] ? ' on' : '' ?>" href="<?= url('shop?cat=' . $k['slug']) ?>"><img src="<?= e(img_s($k['image'])) ?>" alt="" width="28" height="35" loading="lazy"><?= e($k['name']) ?></a><?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<section class="wrap shop">
  <aside class="flt-side" id="filters" aria-label="Filters">
    <div class="fs-h"><h2><?= icon('filter', 18) ?> Filters</h2><button class="ib only-m" data-close aria-label="Close filters"><?= icon('x', 22) ?></button></div>
    <form method="get" action="<?= url('shop') ?>" data-filter>
      <?php foreach (['dept' => $dept, 'cat' => $cat, 'q' => $q, 'sort' => $sort] as $k => $v) if ($v !== '') echo '<input type="hidden" name="' . $k . '" value="' . e($v) . '">'; ?>
      <details open class="fg"><summary>Category</summary>
        <div class="fg-b fg-cats">
          <?php foreach ($tree as $d): ?>
          <a class="<?= $curD && $curD['id'] === $d['id'] && !$curC ? 'on' : '' ?>" href="<?= url('shop?dept=' . $d['slug']) ?>"><b><?= e($d['name']) ?></b></a>
          <?php if ($curD && $curD['id'] === $d['id']) foreach ($d['kids'] as $k): ?><a class="sub<?= $curC && $curC['id'] === $k['id'] ? ' on' : '' ?>" href="<?= url('shop?cat=' . $k['slug']) ?>"><?= e($k['name']) ?></a><?php endforeach; ?>
          <?php endforeach; ?>
        </div>
      </details>
      <details open class="fg"><summary>Price</summary>
        <div class="fg-b fg-price">
          <label><span>Min ৳</span><input type="number" name="min" min="0" value="<?= $min ?: '' ?>" placeholder="<?= (int)($bd['mn'] ?? 0) ?>"></label>
          <label><span>Max ৳</span><input type="number" name="max" min="0" value="<?= $max ?: '' ?>" placeholder="<?= (int)($bd['mx'] ?? 0) ?>"></label>
        </div>
      </details>
      <?php if ($szs): ?>
      <details open class="fg"><summary>Size</summary>
        <div class="fg-b fg-size"><?php foreach (array_map('strval', array_keys($szs)) as $s): ?><label class="szc"><input type="checkbox" name="size[]" value="<?= e($s) ?>"<?= in_array($s, $sizes, true) ? ' checked' : '' ?>><span><?= e($s) ?></span></label><?php endforeach; ?></div>
      </details>
      <?php endif; ?>
      <label class="fg-sale"><input type="checkbox" name="sale" value="1"<?= $sale ? ' checked' : '' ?>> On sale only</label>
      <div class="fs-f"><button class="btn btn-dark btn-block" type="submit">Apply filters</button><a class="btn btn-line btn-block" href="<?= $curC ? url('shop?cat=' . $curC['slug']) : ($curD ? url('shop?dept=' . $curD['slug']) : url('shop')) ?>">Clear</a></div>
    </form>
  </aside>
  <div class="shop-main">
    <div class="tb">
      <button class="btn btn-line only-m" data-open="filters"><?= icon('filter', 17) ?> Filter</button>
      <p class="tb-c"><?= $total ?> products</p>
      <label class="tb-s"><span class="only-d">Sort by</span>
        <select data-sort aria-label="Sort products">
          <?php foreach (['' => 'Recommended', 'new' => 'Newest', 'low' => 'Price: low to high', 'high' => 'Price: high to low', 'off' => 'Biggest discount'] as $k => $v): ?><option value="<?= e($qs(['sort' => $k, 'page' => null])) ?>"<?= $sort === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <?php if ($rows): ?>
    <div class="grid"><?php foreach ($rows as $i => $p) echo product_card($p, $i < 8 ? 'eager' : 'lazy'); ?></div>
    <?php if ($pages > 1): ?>
    <nav class="pager" aria-label="Pages">
      <?php for ($i = 1; $i <= $pages; $i++): ?><a class="<?= $i === $pg ? 'on' : '' ?>" href="<?= e($qs(['page' => $i > 1 ? $i : null])) ?>"><?= $i ?></a><?php endfor; ?>
    </nav>
    <?php endif; ?>
    <?php else: ?>
    <div class="empty"><h2>No products found</h2><p>Try another filter or search word.</p><a class="btn btn-dark" href="<?= url('shop') ?>">See all products</a></div>
    <?php endif; ?>
  </div>
</section>
<?php
    site_footer();
    break;

// ---------- PRODUCT ----------
case 'p':
    $st = db()->prepare("SELECT p.*, c.name cat_name, c.slug cat_slug, c.parent_id FROM products p LEFT JOIN categories c ON c.id=p.cat_id WHERE p.slug=? AND p.active=1");
    $st->execute([(string)($parts[1] ?? '')]); $p = $st->fetch();
    if (!$p) not_found();
    $imgs = pimages($p); if (!$imgs) $imgs = [''];
    $d = discount($p);
    $dept = $p['parent_id'] ? cat_by_id((int)$p['parent_id']) : null;
    $sizes = array_values(array_filter(array_map('trim', explode(',', (string)$p['sizes']))));
    $colors = array_values(array_filter(array_map('trim', explode(',', (string)$p['colors']))));
    $data = ['id' => (int)$p['id'], 'name' => $p['name'], 'price' => (int)$p['price'], 'img' => img_s($imgs[0]), 'slug' => $p['slug'], 'sizes' => $p['sizes'], 'free' => (int)$p['free_delivery']];
    $evid = 'vc' . $p['id'] . '-' . bin2hex(random_bytes(4));
    capi_send('ViewContent', ['content_ids' => [(string)$p['id']], 'content_type' => 'product', 'content_name' => $p['name'], 'value' => (int)$p['price'], 'currency' => 'BDT'], [], $evid, full_url('p/' . $p['slug']));
    page_head($p['name'], mb_substr(preg_replace('~\s+~', ' ', (string)$p['description']), 0, 160), $imgs[0], ['<script type="application/ld+json">' . json_encode(['@context' => 'https://schema.org', '@type' => 'Product', 'name' => $p['name'], 'image' => array_map(fn($i) => preg_match('~^https?://~', $i) ? $i : full_url($i), $imgs), 'description' => mb_substr((string)$p['description'], 0, 400), 'sku' => 'SKU-' . $p['id'], 'brand' => ['@type' => 'Brand', 'name' => S('shop_name')], 'offers' => ['@type' => 'Offer', 'url' => full_url('p/' . $p['slug']), 'priceCurrency' => 'BDT', 'price' => (int)$p['price'], 'availability' => (int)$p['stock'] > 0 ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . '</script>']);
    site_header($dept ? 'd-' . $dept['slug'] : '');
    $related = products_where('p.cat_id=? AND p.id<>?', [$p['cat_id'], $p['id']], 'RANDOM()', 10);
    ?>
<div class="wrap">
  <nav class="bc" aria-label="Breadcrumb"><a href="<?= url() ?>">Home</a><?php if ($dept): ?><span>/</span><a href="<?= url('shop?dept=' . $dept['slug']) ?>"><?= e($dept['name']) ?></a><?php endif; ?><span>/</span><a href="<?= url('shop?cat=' . $p['cat_slug']) ?>"><?= e($p['cat_name']) ?></a></nav>
</div>
<section class="wrap pdp" data-pdp='<?= e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>' data-evid="<?= e($evid) ?>">
  <div class="gal">
    <div class="gal-main" data-gal>
      <?php foreach ($imgs as $i => $im): ?><figure class="gm<?= $i === 0 ? ' on' : '' ?>" data-zoom><img src="<?= e(img($im)) ?>" alt="<?= e($p['name']) ?><?= $i ? ' photo ' . ($i + 1) : '' ?>" width="1000" height="1250" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>></figure><?php endforeach; ?>
      <?php if ($d > 0): ?><span class="bd bd-off gal-off">-<?= $d ?>%</span><?php endif; ?>
    </div>
    <?php if (count($imgs) > 1): ?><div class="gal-th"><?php foreach ($imgs as $i => $im): ?><button class="<?= $i === 0 ? 'on' : '' ?>" data-th="<?= $i ?>" aria-label="Photo <?= $i + 1 ?>"><img src="<?= e(img_s($im)) ?>" alt="" width="90" height="112" loading="lazy"></button><?php endforeach; ?></div><?php endif; ?>
  </div>
  <div class="pi">
    <p class="pi-cat"><a href="<?= url('shop?cat=' . $p['cat_slug']) ?>"><?= e($p['cat_name']) ?></a></p>
    <h1><?= e($p['name']) ?></h1>
    <p class="pi-pr"><b><?= tk($p['price']) ?></b><?php if ($d > 0): ?><s><?= tk($p['mrp']) ?></s><i class="bd bd-off">Save <?= tk($p['mrp'] - $p['price']) ?></i><?php endif; ?></p>
    <div class="pi-bdg">
      <?php if ($p['badge'] !== ''): ?><span class="bd"><?= e($p['badge']) ?></span><?php endif; ?>
      <?php if ((int)$p['free_delivery'] === 1): ?><span class="bd bd-free"><?= icon('truck', 14) ?> Free delivery</span><?php endif; ?>
      <span class="bd bd-stock<?= (int)$p['stock'] <= 0 ? ' no' : '' ?>"><?= (int)$p['stock'] > 0 ? ((int)$p['stock'] <= 5 ? 'Only ' . (int)$p['stock'] . ' left' : 'In stock') : 'Sold out' ?></span>
    </div>
    <?php if ($colors): ?><p class="pi-l">Colour: <b><?= e(implode(', ', $colors)) ?></b></p><?php endif; ?>
    <?php if ($sizes): ?>
    <div class="pi-sz">
      <p class="pi-l">Size: <b data-size-label>Select a size</b></p>
      <div class="szs" role="radiogroup" aria-label="Size"><?php foreach ($sizes as $s): ?><button type="button" role="radio" aria-checked="false" data-size="<?= e($s) ?>"><?= e($s) ?></button><?php endforeach; ?></div>
    </div>
    <?php endif; ?>
    <div class="pi-qty">
      <div class="qty"><button type="button" data-q="-1" aria-label="Less"><?= icon('minus', 16) ?></button><input type="number" value="1" min="1" max="20" data-qty aria-label="Quantity"><button type="button" data-q="1" aria-label="More"><?= icon('plus', 16) ?></button></div>
      <button class="btn btn-line pi-wl" data-wl="<?= (int)$p['id'] ?>" aria-label="Add to wishlist"><?= icon('heart', 20) ?></button>
    </div>
    <?php if ((int)$p['stock'] > 0): ?>
    <div class="pi-act"><button class="btn btn-line btn-lg" data-pdp-add><?= icon('bag', 19) ?> <?= e(S('add_cart_text')) ?></button><button class="btn btn-dark btn-lg" data-pdp-buy><?= e(S('buy_now_text')) ?></button></div>
    <?php else: ?><div class="pi-act"><button class="btn btn-lg" disabled>Sold out</button></div><?php endif; ?>
    <ul class="pi-perks">
      <li><?= icon('truck', 18) ?> Inside Dhaka <?= tk((int)S('delivery_inside')) ?>, outside Dhaka <?= tk((int)S('delivery_outside')) ?><?= (int)S('free_over') > 0 ? ', free over ' . tk((int)S('free_over')) : '' ?></li>
      <li><?= icon('cash', 18) ?> Cash on delivery: check before you pay</li>
      <li><?= icon('refresh', 18) ?> Easy size exchange</li>
    </ul>
    <details class="pi-d" open><summary>Description</summary><div><?= nl2br(e((string)$p['description'])) ?></div></details>
    <details class="pi-d"><summary>Delivery &amp; returns</summary><div><?= nl2br(e(S('refund'))) ?></div></details>
  </div>
</section>
<?php if ($related): ?>
<section class="sec wrap reveal">
  <?= section_head('You may also like', url('shop?cat=' . $p['cat_slug'])) ?>
  <div class="rail" data-rail><div class="rail-in"><?php foreach ($related as $r) echo product_card($r); ?></div><button class="arr arr-l" data-rail-prev aria-label="Previous"><?= icon('left', 20) ?></button><button class="arr arr-r" data-rail-next aria-label="Next"><?= icon('right', 20) ?></button></div>
</section>
<?php endif; ?>
<div class="sticky-buy only-m" data-sticky-buy><div><b><?= tk($p['price']) ?></b><?php if ($d > 0): ?><s><?= tk($p['mrp']) ?></s><?php endif; ?></div><?php if ((int)$p['stock'] > 0): ?><button class="btn btn-line" data-pdp-add><?= icon('bag', 18) ?></button><button class="btn btn-dark" data-pdp-buy><?= e(S('buy_now_text')) ?></button><?php endif; ?></div>
<?php
    site_footer();
    break;

// ---------- CART ----------
case 'cart':
    page_head('Cart'); site_header();
    ?>
<section class="wrap cartp">
  <h1>Shopping Cart</h1>
  <div class="cartp-g">
    <div data-cart-page></div>
    <aside class="sum">
      <h2>Order summary</h2>
      <div class="sum-r"><span>Subtotal</span><b data-cart-total>৳0</b></div>
      <p class="sum-n">Delivery charge is added at checkout.</p>
      <a class="btn btn-dark btn-block btn-lg" href="<?= url('checkout') ?>">Proceed to checkout</a>
      <a class="btn btn-line btn-block" href="<?= url('shop') ?>">Continue shopping</a>
    </aside>
  </div>
</section>
<?php
    site_footer();
    break;

// ---------- CHECKOUT ----------
case 'checkout':
    $err = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $name = trim((string)($_POST['name'] ?? '')); $phone = preg_replace('~[^\d+]~', '', (string)($_POST['phone'] ?? ''));
        $addr = trim((string)($_POST['address'] ?? '')); $area = ($_POST['area'] ?? '') === 'outside' ? 'outside' : 'inside';
        $note = trim((string)($_POST['note'] ?? '')); $pay = (string)($_POST['pay'] ?? 'cod'); $trx = trim((string)($_POST['trx'] ?? ''));
        $items = json_decode((string)($_POST['items'] ?? '[]'), true);
        $allowed = ['cod']; foreach (['bkash', 'nagad', 'rocket'] as $k) if (S($k . '_on') === '1' && S($k . '_number') !== '') $allowed[] = $k;
        if (S('cod_on') !== '1') $allowed = array_values(array_diff($allowed, ['cod']));
        if (!csrf_ok()) $err = 'Your session expired. Please try again.';
        elseif (mb_strlen($name) < 2) $err = 'Please write your name.';
        elseif (!preg_match('~^(\+?88)?01[3-9]\d{8}$~', $phone)) $err = 'Please write a correct 11 digit mobile number.';
        elseif (mb_strlen($addr) < 6) $err = 'Please write your full address.';
        elseif (!is_array($items) || !$items) $err = 'Your cart is empty.';
        elseif (!in_array($pay, $allowed, true)) $err = 'Please choose a payment method.';
        elseif ($pay !== 'cod' && mb_strlen($trx) < 6) $err = 'Please write the transaction ID of your payment.';
        else {
            // simple flood guard: max 5 orders per IP per 10 minutes
            $ip = client_ip(); db()->prepare("DELETE FROM attempts WHERE t<?")->execute([time() - 600]);
            $c = db()->prepare("SELECT COUNT(*) FROM attempts WHERE ip=?"); $c->execute([$ip]);
            if ((int)$c->fetchColumn() >= 5) $err = 'Too many orders from your connection. Please call us.';
        }
        if ($err === '') {
            $clean = []; $sub = 0; $free = false;
            foreach (array_slice($items, 0, 30) as $it) {
                $st = db()->prepare("SELECT * FROM products WHERE id=? AND active=1"); $st->execute([(int)($it['id'] ?? 0)]); $pr = $st->fetch();
                if (!$pr) continue;
                $q = max(1, min(20, (int)($it['qty'] ?? 1)));
                $size = mb_substr(trim((string)($it['size'] ?? '')), 0, 20);
                $clean[] = ['id' => (int)$pr['id'], 'name' => $pr['name'], 'price' => (int)$pr['price'], 'qty' => $q, 'size' => $size, 'img' => pimages($pr)[0] ?? ''];
                $sub += (int)$pr['price'] * $q;
                if ((int)$pr['free_delivery'] === 1) $free = true;
            }
            if (!$clean) $err = 'The products in your cart are no longer available.';
            else {
                $fo = (int)S('free_over');
                $del = ($free || ($fo > 0 && $sub >= $fo)) ? 0 : (int)S($area === 'outside' ? 'delivery_outside' : 'delivery_inside');
                $code = strtoupper(substr(base_convert((string)time(), 10, 36), -4) . bin2hex(random_bytes(2)));
                db()->prepare("INSERT INTO orders(code,name,phone,address,area,note,items,subtotal,delivery,total,payment,trx,status,ip,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,'new',?,?)")
                    ->execute([$code, $name, $phone, $addr, $area, $note, json_encode($clean, JSON_UNESCAPED_UNICODE), $sub, $del, $sub + $del, $pay, $trx, client_ip(), time()]);
                db()->prepare("INSERT INTO attempts(ip,t) VALUES(?,?)")->execute([client_ip(), time()]);
                foreach ($clean as $ci) db()->prepare("UPDATE products SET stock=MAX(0,stock-?) WHERE id=?")->execute([$ci['qty'], $ci['id']]);
                $evid = 'pur-' . $code;
                capi_send('Purchase', ['value' => $sub + $del, 'currency' => 'BDT', 'content_ids' => array_map(fn($x) => (string)$x['id'], $clean), 'content_type' => 'product', 'num_items' => array_sum(array_column($clean, 'qty')), 'order_id' => $code], ['phone' => $phone, 'name' => $name], $evid, full_url('checkout'));
                if (S('order_email') !== '' && function_exists('mail')) {
                    $body = "New order $code\n\nName: $name\nPhone: $phone\nAddress: $addr ($area Dhaka)\nPayment: $pay $trx\nNote: $note\n\n";
                    foreach ($clean as $ci) $body .= "- {$ci['name']}" . ($ci['size'] ? " ({$ci['size']})" : '') . " x{$ci['qty']} = " . ($ci['price'] * $ci['qty']) . " Tk\n";
                    $body .= "\nSubtotal: $sub Tk\nDelivery: $del Tk\nTotal: " . ($sub + $del) . " Tk\n";
                    @mail(S('order_email'), "New order $code - " . S('shop_name'), $body, 'Content-Type: text/plain; charset=UTF-8');
                }
                $_SESSION['last_order'] = $code;
                header('Location: ' . url('thanks/' . $code)); exit;
            }
        }
    }
    page_head('Checkout'); site_header();
    $pays = []; if (S('cod_on') === '1') $pays['cod'] = ['Cash on Delivery', 'Pay when you receive the product'];
    foreach (['bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket'] as $k => $n) if (S($k . '_on') === '1' && S($k . '_number') !== '') $pays[$k] = [$n, 'Send Money to ' . S($k . '_number') . ', then write the transaction ID'];
    if (!$pays) $pays['cod'] = ['Cash on Delivery', 'Pay when you receive the product'];
    $P = fn($k) => e((string)($_POST[$k] ?? ''));
    ?>
<section class="wrap co">
  <h1>Checkout</h1>
  <?php if ($err): ?><p class="alert"><?= e($err) ?></p><?php endif; ?>
  <form method="post" class="co-g" data-checkout novalidate>
    <input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
    <input type="hidden" name="items" data-items>
    <div class="co-f">
      <h2>Delivery details</h2>
      <label class="fld"><span>Your name *</span><input name="name" required autocomplete="name" value="<?= $P('name') ?>" placeholder="Full name"></label>
      <label class="fld"><span>Mobile number *</span><input name="phone" required inputmode="tel" autocomplete="tel" value="<?= $P('phone') ?>" placeholder="01XXXXXXXXX"></label>
      <label class="fld"><span>Full address *</span><textarea name="address" required rows="3" autocomplete="street-address" placeholder="House, road, area, thana, district"><?= $P('address') ?></textarea></label>
      <fieldset class="opts"><legend>Delivery area</legend>
        <label class="opt"><input type="radio" name="area" value="inside" <?= ($_POST['area'] ?? 'inside') !== 'outside' ? 'checked' : '' ?> data-del="<?= (int)S('delivery_inside') ?>"><span><b>Inside Dhaka</b><small><?= tk((int)S('delivery_inside')) ?></small></span></label>
        <label class="opt"><input type="radio" name="area" value="outside" <?= ($_POST['area'] ?? '') === 'outside' ? 'checked' : '' ?> data-del="<?= (int)S('delivery_outside') ?>"><span><b>Outside Dhaka</b><small><?= tk((int)S('delivery_outside')) ?></small></span></label>
      </fieldset>
      <fieldset class="opts"><legend>Payment method</legend>
        <?php $fp = array_key_first($pays); foreach ($pays as $k => [$n, $h]): ?>
        <label class="opt"><input type="radio" name="pay" value="<?= $k ?>" <?= ($_POST['pay'] ?? $fp) === $k ? 'checked' : '' ?>><span><b><?= e($n) ?></b><small><?= e($h) ?></small></span><?php if ($k !== 'cod'): ?><img src="<?= url('assets/img/pay/' . $k . '.svg') ?>" alt="" width="54" height="22"><?php endif; ?></label>
        <?php endforeach; ?>
        <label class="fld trx" data-trx hidden><span>Transaction ID *</span><input name="trx" value="<?= $P('trx') ?>" placeholder="e.g. 8N7A6D5C4B"></label>
      </fieldset>
      <label class="fld"><span>Note (optional)</span><input name="note" value="<?= $P('note') ?>" placeholder="Anything we should know"></label>
    </div>
    <aside class="sum co-sum">
      <h2>Your order</h2>
      <div data-co-items></div>
      <div class="sum-r"><span>Subtotal</span><b data-co-sub>৳0</b></div>
      <div class="sum-r"><span>Delivery</span><b data-co-del>৳0</b></div>
      <div class="sum-r sum-t"><span>Total</span><b data-co-total>৳0</b></div>
      <button class="btn btn-dark btn-block btn-lg" type="submit" data-co-btn>Confirm order</button>
      <p class="sum-n"><?= icon('shield', 15) ?> Our team will call you to confirm the order.</p>
    </aside>
  </form>
</section>
<script>window.DELIV=<?= json_encode(['in' => (int)S('delivery_inside'), 'out' => (int)S('delivery_outside'), 'free' => (int)S('free_over')]) ?>;</script>
<?php
    site_footer();
    break;

case 'thanks':
    $code = (string)($parts[1] ?? '');
    $st = db()->prepare("SELECT * FROM orders WHERE code=?"); $st->execute([$code]); $o = $st->fetch();
    if (!$o) not_found();
    $mine = ($_SESSION['last_order'] ?? '') === $code;
    page_head('Order placed'); site_header();
    $items = json_decode((string)$o['items'], true) ?: [];
    ?>
<section class="wrap thanks">
  <div class="th-ic"><?= icon('check', 40) ?></div>
  <h1>Thank you! Your order is placed.</h1>
  <p>Order number <b><?= e($o['code']) ?></b>. We will call <?= $mine ? e($o['phone']) : 'you' ?> soon to confirm it.</p>
  <?php if ($mine): ?>
  <div class="sum th-sum">
    <?php foreach ($items as $it): ?><div class="sum-i"><img src="<?= e(img_s($it['img'])) ?>" alt="" width="56" height="70"><span><?= e($it['name']) ?><?= $it['size'] ? ' <small>(' . e($it['size']) . ')</small>' : '' ?> × <?= (int)$it['qty'] ?></span><b><?= tk($it['price'] * $it['qty']) ?></b></div><?php endforeach; ?>
    <div class="sum-r"><span>Delivery</span><b><?= tk($o['delivery']) ?></b></div>
    <div class="sum-r sum-t"><span>Total</span><b><?= tk($o['total']) ?></b></div>
  </div>
  <?php endif; ?>
  <div class="th-a"><a class="btn btn-dark" href="<?= url('shop') ?>">Continue shopping</a><a class="btn btn-line" href="<?= url('track?code=' . urlencode($o['code'])) ?>">Track order</a></div>
</section>
<?php if ($mine): ?><script>window.ORDER_DONE=<?= json_encode(['code' => $o['code'], 'value' => (int)$o['total'], 'ids' => array_map(fn($x) => (string)$x['id'], $items), 'n' => array_sum(array_column($items, 'qty'))]) ?>;</script><?php endif; ?>
<?php
    unset($_SESSION['last_order']);
    site_footer();
    break;

case 'track':
    $code = strtoupper(trim((string)($_GET['code'] ?? ''))); $ph = preg_replace('~\D~', '', (string)($_GET['phone'] ?? ''));
    $o = null;
    if ($code !== '' && $ph !== '') { $st = db()->prepare("SELECT * FROM orders WHERE code=? AND REPLACE(phone,'+','') LIKE ?"); $st->execute([$code, '%' . substr($ph, -10)]); $o = $st->fetch(); }
    page_head('Track order'); site_header();
    $steps = ['new' => 'Order placed', 'confirmed' => 'Confirmed', 'shipped' => 'On the way', 'delivered' => 'Delivered'];
    ?>
<section class="wrap narrow">
  <h1>Track your order</h1>
  <form class="trk" method="get" action="<?= url('track') ?>">
    <label class="fld"><span>Order number</span><input name="code" value="<?= e($code) ?>" required placeholder="e.g. AB12CD34"></label>
    <label class="fld"><span>Mobile number</span><input name="phone" value="<?= e((string)($_GET['phone'] ?? '')) ?>" required inputmode="tel" placeholder="01XXXXXXXXX"></label>
    <button class="btn btn-dark">Track</button>
  </form>
  <?php if ($code !== '' && $ph !== ''): if (!$o): ?><p class="alert">No order found. Please check the number.</p><?php else: $keys = array_keys($steps); $cur = array_search($o['status'], $keys, true); ?>
  <div class="trk-r">
    <p>Order <b><?= e($o['code']) ?></b>, total <b><?= tk($o['total']) ?></b></p>
    <?php if (in_array($o['status'], ['cancelled', 'returned'], true)): ?><p class="alert">This order is <?= e($o['status']) ?>.</p><?php else: ?>
    <ol class="steps"><?php foreach ($steps as $k => $v): $i = array_search($k, $keys, true); ?><li class="<?= $cur !== false && $i <= $cur ? 'done' : '' ?>"><span><?= icon('check', 14) ?></span><?= $v ?></li><?php endforeach; ?></ol>
    <?php endif; ?>
  </div>
  <?php endif; endif; ?>
</section>
<?php
    site_footer();
    break;

case 'wishlist':
    page_head('Wishlist'); site_header();
    ?>
<section class="wrap sec">
  <h1 class="pg-h">My Wishlist</h1>
  <div class="grid" data-wl-page></div>
  <div class="empty" data-wl-empty hidden><h2>Your wishlist is empty</h2><p>Tap the heart on any product to save it here.</p><a class="btn btn-dark" href="<?= url('shop') ?>">Start shopping</a></div>
</section>
<?php
    site_footer();
    break;

case 'page':
    $k = (string)($parts[1] ?? '');
    $map = ['about' => 'About us', 'privacy' => 'Privacy Policy', 'refund' => 'Refund and Returns Policy', 'terms' => 'Terms & Conditions', 'contact' => 'Contact us'];
    if (!isset($map[$k])) not_found();
    page_head($map[$k]); site_header();
    echo '<section class="wrap narrow txt"><h1>' . e($map[$k]) . '</h1>';
    if ($k === 'contact') {
        $tel = preg_replace('~[^\d+]~', '', S('phone'));
        echo '<div class="ct-g"><a class="ct-c" href="tel:' . e($tel) . '">' . icon('phone', 26) . '<b>Call us</b><span>' . e(S('phone')) . '</span></a>';
        if (S('email') !== '') echo '<a class="ct-c" href="mailto:' . e(S('email')) . '">' . icon('mail', 26) . '<b>Email</b><span>' . e(S('email')) . '</span></a>';
        echo '<div class="ct-c">' . icon('pin', 26) . '<b>Address</b><span>' . e(S('address')) . '</span></div></div>';
    } else echo '<div class="txt-b">' . nl2br(e(S($k))) . '</div>';
    echo '</section>';
    site_footer();
    break;

default:
    not_found();
}
