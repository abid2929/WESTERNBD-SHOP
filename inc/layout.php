<?php
// Shared storefront layout: <head>, header with mega menu, footer, product card, icons.

function icon(string $n, int $s = 20): string {
    static $I = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'heart' => '<path d="M12 20s-7-4.4-9.2-8.6C1.2 8.2 3.1 4.5 6.6 4.5c2.1 0 3.6 1.2 4.4 2.6.8-1.4 2.3-2.6 4.4-2.6 3.5 0 5.4 3.7 3.8 6.9C19 15.6 12 20 12 20z"/>',
        'bag' => '<path d="M5 8h14l-1.2 12H6.2z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>',
        'menu' => '<path d="M3 6h18M3 12h18M3 18h18"/>',
        'x' => '<path d="M6 6l12 12M18 6 6 18"/>',
        'down' => '<path d="m6 9 6 6 6-6"/>',
        'left' => '<path d="m15 6-6 6 6 6"/>',
        'right' => '<path d="m9 6 6 6-6 6"/>',
        'arrow' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2"/>',
        'truck' => '<path d="M3 6h11v9H3zM14 9h4l3 3v3h-7z"/><circle cx="7" cy="17.5" r="1.8"/><circle cx="17.5" cy="17.5" r="1.8"/>',
        'cash' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6 9.5v5M18 9.5v5"/>',
        'refresh' => '<path d="M20 11A8 8 0 0 0 5.6 6.6L3 9M4 13a8 8 0 0 0 14.4 4.4L21 15"/><path d="M3 4v5h5M21 20v-5h-5"/>',
        'shield' => '<path d="M12 3 4.5 6v5.5c0 4.6 3.2 8 7.5 9.5 4.3-1.5 7.5-4.9 7.5-9.5V6z"/><path d="m8.8 12 2.2 2.2 4.4-4.4"/>',
        'filter' => '<path d="M4 6h16M7 12h10M10 18h4"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'trash' => '<path d="M4 7h16M10 11v6M14 11v6M6 7l1 13h10l1-13M9 7V4h6v3"/>',
        'check' => '<path d="m5 12 5 5 9-10"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>',
        'pin' => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
        'wa' => '<path d="M4 20l1.2-4.2A8 8 0 1 1 8.4 19z"/><path d="M9.2 8.6c.3 2.6 3 5.4 5.9 6l1.2-1.4-1.9-1-1 .9c-1-.4-2.1-1.5-2.5-2.5l.9-1-1-1.9z"/>',
        'fb' => '<path d="M14 8h2.5V4.5H14A4 4 0 0 0 10 8.5V11H7.5v3.5H10V21h3.5v-6.5H16l.5-3.5h-3V8.8c0-.5.3-.8.5-.8z"/>',
        'ig' => '<rect x="3.5" y="3.5" width="17" height="17" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r=".6"/>',
        'tt' => '<path d="M14 3v11.5a3.5 3.5 0 1 1-3.5-3.5"/><path d="M14 3c.4 2.8 2.3 4.6 5 4.8"/>',
        'yt' => '<rect x="2.5" y="5.5" width="19" height="13" rx="4"/><path d="m10 9 5 3-5 3z"/>',
        'star' => '<path d="m12 3 2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1-4.4-4.3 6.1-.9z"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    ];
    $fill = in_array($n, ['fb'], true) ? 'currentColor' : 'none';
    return '<svg class="ic" width="' . $s . '" height="' . $s . '" viewBox="0 0 24 24" fill="' . $fill . '" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($I[$n] ?? '') . '</svg>';
}

function tree(): array {
    static $t = null;
    if ($t !== null) return $t;
    $all = categories(); $t = [];
    foreach ($all as $c) if ((int)$c['parent_id'] === 0) { $c['kids'] = []; $t[$c['id']] = $c; }
    foreach ($all as $c) if ((int)$c['parent_id'] !== 0 && isset($t[$c['parent_id']])) $t[$c['parent_id']]['kids'][] = $c;
    return $t;
}

function coll_sizes(int $cid): array {
    static $all = null;
    if ($all === null) {
        $all = [];
        foreach (db()->query("SELECT cat_id, sizes FROM products WHERE active=1 AND sizes<>''") as $r) foreach (explode(',', (string)$r['sizes']) as $z) { $z = trim($z); if ($z !== '') $all[(int)$r['cat_id']][$z] = 1; }
    }
    $z = array_map('strval', array_keys($all[$cid] ?? []));
    $ord = ['XS', 'S', 'M', 'L', 'XL', 'XXL', '3XL'];
    usort($z, function ($a, $b) use ($ord) { $x = array_search($a, $ord, true); $y = array_search($b, $ord, true); if ($x !== false && $y !== false) return $x <=> $y; return strnatcmp($a, $b); });
    return array_slice($z, 0, 6);
}

function pay_badges(): string {
    $names = ['visa' => 'VISA', 'mc' => 'Mastercard', 'amex' => 'AMEX', 'bkash' => 'bKash', 'nagad' => 'Nagad', 'rocket' => 'Rocket', 'upay' => 'Upay'];
    $show = [];
    if (S('show_cards') === '1') $show = ['visa', 'mc', 'amex'];
    foreach (['bkash', 'nagad', 'rocket'] as $k) if (S($k . '_on') === '1' || S('show_cards') === '1') $show[] = $k;
    if (S('show_cards') === '1') $show[] = 'upay';
    $h = '<div class="payb">';
    foreach (array_unique($show) as $k) $h .= '<span class="pb"><img src="' . url('assets/img/pay/' . $k . '.svg') . '" alt="' . $names[$k] . '" loading="lazy" width="54" height="22"></span>';
    if (S('cod_on') === '1') $h .= '<span class="pb pb-cod">' . icon('cash', 15) . '<b>Cash on Delivery</b></span>';
    return $h . '</div>';
}

function logo_html(string $cls = 'logo'): string {
    $lg = S('logo');
    $inner = $lg !== '' ? '<img src="' . e(img($lg)) . '" alt="' . e(S('shop_name')) . '" height="44">' : '<span class="wm"><b class="' . trim(bnc(S('shop_name'))) . '">' . e(S('shop_name')) . '</b>' . (S('shop_tag') !== '' ? '<small class="' . trim(bnc(S('shop_tag'))) . '">' . e(S('shop_tag')) . '</small>' : '') . '</span>';
    return '<a class="' . $cls . '" href="' . url() . '" aria-label="' . e(S('shop_name')) . ' home">' . $inner . '</a>';
}

function page_head(string $title = '', string $desc = '', string $image = '', array $extra = []): void {
    $t = $title !== '' ? $title . ' | ' . S('shop_name') : S('shop_name') . ' | ' . S('home_title');
    $d = $desc !== '' ? $desc : S('meta_desc');
    $fav = S('favicon') !== '' ? img(S('favicon')) : url('assets/img/favicon.svg');
    $pix = trim(S('pixel_id'));
    ?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($t) ?></title>
<meta name="description" content="<?= e(mb_substr($d, 0, 300)) ?>">
<meta name="theme-color" content="#111111">
<link rel="icon" href="<?= e($fav) ?>">
<link rel="canonical" href="<?= e(full_url(ltrim(strtok($_SERVER['REQUEST_URI'] ?? '', '?') ?: '', '/') === trim(base(), '/') ? '' : substr((string)strtok($_SERVER['REQUEST_URI'] ?? '/', '?'), strlen(base())))) ?>">
<meta property="og:type" content="website">
<meta property="og:title" content="<?= e($t) ?>">
<meta property="og:description" content="<?= e(mb_substr($d, 0, 300)) ?>">
<?php if ($image !== ''): ?><meta property="og:image" content="<?= e(preg_match('~^https?://~', $image) ? $image : full_url($image)) ?>"><?php endif; ?>
<?php if (S('fb_domain_verify') !== ''): ?><meta name="facebook-domain-verification" content="<?= e(S('fb_domain_verify')) ?>">
<?php endif; ?><?php if (S('google_verify') !== ''): ?><meta name="google-site-verification" content="<?= e(S('google_verify')) ?>">
<?php endif; ?>
<link rel="preload" href="<?= url('assets/fonts/poppins-600-latin.woff2') ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
<?php foreach ($extra as $x) echo $x, "\n"; ?>
<?php if ($pix !== ''): ?>
<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','<?= e($pix) ?>');fbq('track','PageView');</script>
<?php endif; ?>
<?php if (S('ga4_id') !== ''): ?><script async src="https://www.googletagmanager.com/gtag/js?id=<?= e(S('ga4_id')) ?>"></script><script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}gtag('js',new Date());gtag('config','<?= e(S('ga4_id')) ?>');</script>
<?php endif; ?><?= S('head_code') ?>
</head>
<?php
}

function site_header(string $active = ''): void {
    $tree = tree();
    $q = (string)($_GET['q'] ?? '');
    ?>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="hdr" id="hdr">
  <div class="hdr-top wrap">
    <button class="ib only-m" data-open="drawer" aria-label="Open menu"><?= icon('menu', 24) ?></button>
    <?= logo_html() ?>
    <form class="srch" action="<?= url('shop') ?>" method="get" role="search">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search for products..." aria-label="Search products" autocomplete="off" id="srchIn">
      <button type="submit" aria-label="Search"><?= icon('search', 19) ?></button>
      <div class="sugg" id="sugg" hidden></div>
    </form>
    <div class="hdr-ic">
      <button class="ib only-m" data-open="msearch" aria-label="Search"><?= icon('search', 22) ?></button>
      <a class="ib" href="<?= url('wishlist') ?>" aria-label="Wishlist"><?= icon('heart', 22) ?><i class="cnt" data-wl-count hidden>0</i></a>
      <button class="ib cart-btn" data-open="cart" aria-label="Cart"><?= icon('bag', 23) ?><i class="cnt" data-cart-count hidden>0</i><span class="ct only-d" data-cart-total>৳0</span></button>
    </div>
  </div>
  <nav class="mnav" aria-label="Main menu">
    <ul class="wrap mnav-in">
      <li><a href="<?= url() ?>" class="<?= $active === 'home' ? 'on' : '' ?>">Home</a></li>
      <li><a href="<?= url('shop') ?>" class="<?= $active === 'shop' ? 'on' : '' ?>">All Products</a></li>
      <?php foreach ($tree as $d): if (!$d['in_menu']) continue; ?>
      <li class="has-mm">
        <a href="<?= url('shop?dept=' . $d['slug']) ?>" class="<?= ($active === 'd-' . $d['slug'] ? 'on' : '') . bnc($d['name']) ?>"><?= e($d['name']) ?><?= icon('down', 14) ?></a>
        <?php if ($d['kids']): ?>
        <div class="mm" role="menu">
          <div class="wrap mm-in">
            <div class="mm-cols">
              <?php foreach ($d['kids'] as $k): if (!$k['in_menu']) continue; $sz = coll_sizes((int)$k['id']); ?>
              <div class="mm-col">
                <a class="mm-ch" href="<?= url('shop?cat=' . $k['slug']) ?>" data-mm-img="<?= e(img_s($k['image'])) ?>"><?= e($k['name']) ?></a>
                <a href="<?= url('shop?cat=' . $k['slug'] . '&sort=new') ?>">New In</a>
                <a href="<?= url('shop?cat=' . $k['slug'] . '&sale=1') ?>">On Sale</a>
                <a href="<?= url('shop?cat=' . $k['slug'] . '&sort=low') ?>">Best Price</a>
                <?php if ($sz): ?><span class="mm-sz"><?php foreach ($sz as $z): ?><a href="<?= url('shop?cat=' . $k['slug'] . '&size[]=' . rawurlencode($z)) ?>"><?= e($z) ?></a><?php endforeach; ?></span><?php endif; ?>
              </div>
              <?php endforeach; ?>
            </div>
            <a class="mm-feat" href="<?= url('shop?dept=' . $d['slug']) ?>" data-def-img="<?= e(img_s($d['image'])) ?>" data-def-t="Shop all <?= e($d['name']) ?>"><img src="<?= e(img_s($d['image'])) ?>" alt="" loading="lazy" width="300" height="375"><span>Shop all <?= e($d['name']) ?> <?= icon('arrow', 16) ?></span></a>
          </div>
        </div>
        <?php endif; ?>
      </li>
      <?php endforeach; ?>
      <li><a href="<?= url('shop?sale=1') ?>" class="sale-l<?= $active === 'sale' ? ' on' : '' ?>">Sale</a></li>
    </ul>
  </nav>
</header>
<div class="msearch" id="msearch" hidden>
  <form action="<?= url('shop') ?>" method="get" class="wrap"><input type="search" name="q" placeholder="Search for products..." aria-label="Search products"><button aria-label="Search"><?= icon('search', 20) ?></button></form>
</div>

<aside class="drawer" id="drawer" aria-label="Menu" hidden>
  <div class="dr-h"><?= logo_html('logo sm') ?><button class="ib" data-close aria-label="Close menu"><?= icon('x', 24) ?></button></div>
  <nav class="dr-nav">
    <a href="<?= url() ?>">Home</a>
    <a href="<?= url('shop?sort=new') ?>">New Arrivals</a>
    <?php foreach ($tree as $d): if (!$d['in_menu']) continue; ?>
    <details>
      <summary><?= e($d['name']) ?><?= icon('down', 18) ?></summary>
      <div class="dr-sub">
        <a href="<?= url('shop?dept=' . $d['slug']) ?>"><b>Shop all <?= e($d['name']) ?></b></a>
        <?php foreach ($d['kids'] as $k): if (!$k['in_menu']) continue; ?><a href="<?= url('shop?cat=' . $k['slug']) ?>"><img src="<?= e(img_s($k['image'])) ?>" alt="" loading="lazy" width="36" height="45"><?= e($k['name']) ?></a><?php endforeach; ?>
      </div>
    </details>
    <?php endforeach; ?>
    <a href="<?= url('shop?sale=1') ?>" class="sale-l">Sale</a>
    <a href="<?= url('wishlist') ?>">Wishlist</a>
    <a href="<?= url('track') ?>">Track order</a>
    <a href="<?= url('page/contact') ?>">Contact us</a>
  </nav>
  <div class="dr-f"><a href="tel:<?= e(preg_replace('~[^\d+]~', '', S('phone'))) ?>"><?= icon('phone', 18) ?> <?= e(S('phone')) ?></a></div>
</aside>

<aside class="cartd" id="cart" aria-label="Shopping cart" hidden>
  <div class="cd-h"><h2>Your Cart <span data-cart-count2></span></h2><button class="ib" data-close aria-label="Close cart"><?= icon('x', 24) ?></button></div>
  <div class="cd-free" data-free-bar></div>
  <div class="cd-items" data-cart-items></div>
  <div class="cd-f">
    <div class="cd-sub"><span>Subtotal</span><b data-cart-total>৳0</b></div>
    <a class="btn btn-dark btn-block" href="<?= url('checkout') ?>">Checkout</a>
    <a class="btn btn-line btn-block" href="<?= url('cart') ?>">View cart</a>
  </div>
</aside>
<div class="scrim" id="scrim" hidden></div>
<main id="main">
<?php
}

function site_footer(): void {
    $tree = tree();
    $tel = preg_replace('~[^\d+]~', '', S('phone'));
    $wa = preg_replace('~\D~', '', S('whatsapp') !== '' ? S('whatsapp') : S('phone'));
    if (str_starts_with($wa, '01')) $wa = '88' . $wa;
    $soc = ['facebook' => 'fb', 'instagram' => 'ig', 'tiktok' => 'tt', 'youtube' => 'yt'];
    ?>
</main>
<section class="news">
  <div class="wrap news-in reveal">
    <p class="eyebrow">Stay in the loop</p>
    <h2>Subscribe to get the latest updates</h2>
    <p class="news-p">New arrivals, offers and restocks, first.</p>
    <form class="news-f" data-news>
      <input type="text" name="contact" placeholder="Your email or phone number" aria-label="Email or phone" required>
      <button class="btn btn-dark" type="submit">Subscribe</button>
    </form>
    <p class="news-msg" data-news-msg hidden></p>
  </div>
</section>
<footer class="ft">
  <div class="ft-top">
    <div class="wrap ft-grid">
      <div class="ft-brand">
        <?= logo_html('logo ft-logo') ?>
        <p><?= e(S('footer_about')) ?></p>
        <div class="soc">
          <?php foreach ($soc as $k => $ic): if (S($k) === '') continue; ?><a href="<?= e(S($k)) ?>" target="_blank" rel="noopener" aria-label="<?= ucfirst($k) ?>"><?= icon($ic, 18) ?></a><?php endforeach; ?>
        </div>
      </div>
      <div>
        <h3>Information</h3>
        <ul class="ft-info">
          <li><?= icon('pin', 16) ?><span><?= e(S('address')) ?></span></li>
          <li><?= icon('phone', 16) ?><a href="tel:<?= e($tel) ?>"><?= e(S('phone')) ?></a></li>
          <?php if (S('email') !== ''): ?><li><?= icon('mail', 16) ?><a href="mailto:<?= e(S('email')) ?>"><?= e(S('email')) ?></a></li><?php endif; ?>
          <?php if (S('trade_license') !== ''): ?><li><?= icon('shield', 16) ?><span>Trade Lic: <?= e(S('trade_license')) ?></span></li><?php endif; ?>
        </ul>
      </div>
      <div>
        <h3>Important Links</h3>
        <ul>
          <li><a href="<?= url('page/about') ?>">About us</a></li>
          <li><a href="<?= url('page/contact') ?>">Contact us</a></li>
          <li><a href="<?= url('track') ?>">Track your order</a></li>
          <li><a href="<?= url('page/privacy') ?>">Privacy Policy</a></li>
          <li><a href="<?= url('page/refund') ?>">Refund and Returns Policy</a></li>
          <li><a href="<?= url('page/terms') ?>">Terms &amp; Conditions</a></li>
        </ul>
      </div>
      <div>
        <h3>Payments</h3>
        <p class="ft-small">Pay with</p>
        <?= pay_badges() ?>
      </div>
    </div>
  </div>
  <div class="ft-map">
    <div class="wrap">
      <?php foreach ($tree as $d): if (!$d['kids']) continue; ?>
      <div class="fm-row">
        <a class="fm-h" href="<?= url('shop?dept=' . $d['slug']) ?>"><?= e($d['name']) ?></a>
        <div class="fm-l"><?php foreach ($d['kids'] as $k): ?><a href="<?= url('shop?cat=' . $k['slug']) ?>"><?= e($k['name']) ?></a><?php endforeach; ?></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="ft-bot">
    <div class="wrap ft-bot-in">
      <p>© <?= date('Y') ?> <?= e(S('shop_name')) ?>. All rights reserved.</p>
      <p class="credit"><small class="cr-l">Designed &amp; developed by</small><span class="cr-g"><a class="cr" href="https://www.linkedin.com/in/abid-islam-a926ab2b5/" target="_blank" rel="noopener"><i class="cr-in" aria-hidden="true">in</i>Abid Islam</a> <a class="cr" href="https://boostnixmedia.com/" target="_blank" rel="noopener"><i class="cr-b" aria-hidden="true">B</i>Boostnix Media</a></span></p>
    </div>
  </div>
</footer>
<div class="flt">
  <?php if (S('float_wa') === '1' && $wa !== ''): ?><a class="flt-b flt-wa" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener" aria-label="WhatsApp"><?= icon('wa', 24) ?></a><?php endif; ?>
  <?php if (S('float_call') === '1' && $tel !== ''): ?><a class="flt-b flt-call" href="tel:<?= e($tel) ?>" aria-label="Call us"><?= icon('phone', 22) ?></a><?php endif; ?>
</div>
<div class="toast" id="toast" role="status" aria-live="polite"></div>
<script>window.SHOP=<?= json_encode(['base' => base(), 'free' => (int)S('free_over'), 'pixel' => S('pixel_id') !== '', 'csrf' => csrf()], JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="<?= asset('assets/js/app.js') ?>" defer></script>
</body>
</html>
<?php
}

function product_card(array $p, string $lazy = 'lazy'): string {
    $imgs = pimages($p);
    $d = discount($p);
    $h = '<article class="pc" data-pid="' . (int)$p['id'] . '">';
    $h .= '<a class="pc-img" href="' . url('p/' . $p['slug']) . '">';
    $h .= '<img src="' . e(img_s($imgs[0] ?? '')) . '" alt="' . e($p['name']) . '" loading="' . $lazy . '" width="500" height="625">';
    if (isset($imgs[1])) $h .= '<img class="pc-alt" src="' . e(img_s($imgs[1])) . '" alt="" loading="lazy" width="500" height="625">';
    $h .= '<span class="pc-bdg">';
    if ($d > 0) $h .= '<i class="bd bd-off">-' . $d . '%</i>';
    if ($p['badge'] !== '' && $p['badge'] !== null) $h .= '<i class="bd">' . e($p['badge']) . '</i>';
    if ((int)$p['free_delivery'] === 1) $h .= '<i class="bd bd-free">Free delivery</i>';
    $h .= '</span>';
    if ((int)$p['stock'] <= 0) $h .= '<span class="pc-out">Sold out</span>';
    $h .= '</a>';
    $h .= '<button class="pc-wl" data-wl="' . (int)$p['id'] . '" aria-label="Add to wishlist">' . icon('heart', 18) . '</button>';
    $h .= '<div class="pc-b"><p class="pc-cat">' . e($p['cat_name'] ?? '') . '</p>';
    $h .= '<h3 class="pc-n"><a href="' . url('p/' . $p['slug']) . '">' . e($p['name']) . '</a></h3>';
    $h .= '<p class="pc-p"><b>' . tk($p['price']) . '</b>' . ($d > 0 ? '<s>' . tk($p['mrp']) . '</s>' : '') . '</p>';
    $data = e(json_encode(['id' => (int)$p['id'], 'name' => $p['name'], 'price' => (int)$p['price'], 'img' => img_s($imgs[0] ?? ''), 'slug' => $p['slug'], 'sizes' => $p['sizes'], 'free' => (int)$p['free_delivery']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    $h .= (int)$p['stock'] > 0 ? '<button class="btn btn-dark pc-add" data-add="' . $data . '">' . e(S('add_cart_text')) . '</button>' : '<button class="btn pc-add" disabled>Sold out</button>';
    return $h . '</div></article>';
}
