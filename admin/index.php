<?php
// Admin panel (Bangla). Password-only login.
declare(strict_types=1);
require dirname(__DIR__) . '/inc/core.php';
start_session();
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: SAMEORIGIN');

$P = (string)($_GET['p'] ?? 'dash');
$A = fn(string $q = '') => url('admin/' . ($q !== '' ? '?' . $q : ''));
function flash(string $m = '', string $t = 'ok'): ?array { if ($m !== '') { $_SESSION['flash'] = [$m, $t]; return null; } $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function go(string $q): never { header('Location: ' . url('admin/' . ($q !== '' ? '?' . $q : ''))); exit; }
function post(string $k, string $d = ''): string { return trim((string)($_POST[$k] ?? $d)); }
function chk(string $k): int { return !empty($_POST[$k]) ? 1 : 0; }
function bn_num($n): string { return strtr((string)$n, ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']); }
function tkb($n): string { return '৳' . bn_num(number_format((float)$n)); }

// ---------- login / logout ----------
if ($P === 'logout') { session_destroy(); header('Location: ' . url('admin/')); exit; }
$logged = !empty($_SESSION['admin']) && ($_SESSION['admin_h'] ?? '') === substr(S('admin_pass'), -20);
if (!$logged) {
    $err = ''; $setup = S('admin_pass') === '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $ip = 'login:' . client_ip();
        db()->prepare("DELETE FROM attempts WHERE t<?")->execute([time() - 900]);
        $c = db()->prepare("SELECT COUNT(*) FROM attempts WHERE ip=?"); $c->execute([$ip]);
        if ((int)$c->fetchColumn() >= 8) $err = 'অনেকবার ভুল পাসওয়ার্ড দেওয়া হয়েছে। ১৫ মিনিট পর আবার চেষ্টা করুন।';
        elseif (!csrf_ok()) $err = 'আবার চেষ্টা করুন।';
        elseif ($setup) {
            $pw = (string)($_POST['pw'] ?? '');
            if (mb_strlen($pw) < 6) $err = 'পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের দিন।';
            else { S_set('admin_pass', password_hash($pw, PASSWORD_DEFAULT)); S('__reset'); session_regenerate_id(true); $_SESSION['admin'] = 1; $_SESSION['admin_h'] = substr(S('admin_pass'), -20); go(''); }
        } elseif (password_verify((string)($_POST['pw'] ?? ''), S('admin_pass'))) {
            session_regenerate_id(true); $_SESSION['admin'] = 1; $_SESSION['admin_h'] = substr(S('admin_pass'), -20);
            db()->prepare("DELETE FROM attempts WHERE ip=?")->execute([$ip]); go('');
        } else { db()->prepare("INSERT INTO attempts(ip,t) VALUES(?,?)")->execute([$ip, time()]); $err = 'পাসওয়ার্ড ভুল হয়েছে।'; }
    }
    ?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>অ্যাডমিন লগইন</title><link rel="stylesheet" href="<?= asset('admin/admin.css') ?>"></head>
<body class="login-b"><form class="login" method="post">
<div class="lg-logo"><?= e(S('shop_name')) ?></div>
<h1><?= $setup ? 'নতুন পাসওয়ার্ড দিন' : 'অ্যাডমিন প্যানেল' ?></h1>
<p><?= $setup ? 'এই পাসওয়ার্ড দিয়ে পরে লগইন করবেন। মনে রাখুন।' : 'পাসওয়ার্ড দিয়ে ঢুকুন' ?></p>
<?php if ($err): ?><div class="msg bad"><?= e($err) ?></div><?php endif; ?>
<input type="hidden" name="csrf" value="<?= e(csrf()) ?>">
<div class="pw"><input type="password" name="pw" placeholder="পাসওয়ার্ড" required autofocus autocomplete="current-password"><button type="button" onclick="var i=this.previousElementSibling;i.type=i.type==='password'?'text':'password';this.textContent=i.type==='password'?'দেখুন':'লুকান'">দেখুন</button></div>
<button class="b b-dark b-full" type="submit"><?= $setup ? 'সেভ করে ঢুকুন' : 'লগইন' ?></button>
<a class="lg-back" href="<?= url() ?>">← ওয়েবসাইটে ফিরে যান</a>
</form></body></html><?php
    exit;
}

// ---------- actions (POST) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) { flash('সেশন শেষ হয়ে গেছে, আবার চেষ্টা করুন।', 'bad'); go($_SERVER['QUERY_STRING'] ?? ''); }
    $do = post('do');
    // settings forms: every field named s[key]
    if ($do === 'settings') {
        foreach ((array)($_POST['s'] ?? []) as $k => $v) if (array_key_exists($k, defaults()) && $k !== 'admin_pass') S_set($k, trim((string)$v));
        foreach ((array)($_POST['cb'] ?? []) as $k => $_) S_set($k, !empty($_POST['s'][$k]) ? '1' : '0');
        foreach (['logo', 'favicon'] as $k) {
            if (!empty($_FILES[$k]['name'])) { $f = save_upload($_FILES[$k], $k); if ($f) S_set($k, $f); }
            if (!empty($_POST['rm_' . $k])) S_set($k, '');
        }
        flash('সেভ হয়েছে ✓'); go('p=' . $P);
    }
    if ($do === 'product_save') {
        $id = (int)post('id');
        $name = post('name');
        if ($name === '') { flash('প্রোডাক্টের নাম লিখুন।', 'bad'); go('p=product&id=' . $id); }
        $old = []; if ($id) { $s = db()->prepare("SELECT images FROM products WHERE id=?"); $s->execute([$id]); $old = json_decode((string)$s->fetchColumn(), true) ?: []; }
        $keep = array_values(array_intersect((array)($_POST['keep'] ?? []), $old));
        $order = array_map('intval', (array)($_POST['main'] ?? []));
        $imgs = $keep;
        if (!empty($_FILES['imgs']['name'][0])) {
            foreach ($_FILES['imgs']['name'] as $i => $n) {
                $f = save_upload(['name' => $n, 'type' => $_FILES['imgs']['type'][$i], 'tmp_name' => $_FILES['imgs']['tmp_name'][$i], 'error' => $_FILES['imgs']['error'][$i], 'size' => $_FILES['imgs']['size'][$i]], 'p');
                if ($f) $imgs[] = $f;
            }
        }
        $main = post('main_img'); if ($main !== '' && in_array($main, $imgs, true)) { $imgs = array_values(array_diff($imgs, [$main])); array_unshift($imgs, $main); }
        $vals = [$name, (int)post('cat_id'), max(0, (int)post('price')), max(0, (int)post('mrp')), json_encode(array_values($imgs)), post('sizes'), post('colors'), post('description'), post('badge'), chk('free_delivery'), max(0, (int)post('stock')), chk('new_arrival'), (int)post('sort'), chk('active')];
        if ($id) {
            db()->prepare("UPDATE products SET name=?,cat_id=?,price=?,mrp=?,images=?,sizes=?,colors=?,description=?,badge=?,free_delivery=?,stock=?,new_arrival=?,sort=?,active=? WHERE id=?")->execute([...$vals, $id]);
        } else {
            db()->prepare("INSERT INTO products(name,cat_id,price,mrp,images,sizes,colors,description,badge,free_delivery,stock,new_arrival,sort,active,slug,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)")->execute([...$vals, uniq_slug('products', $name), time()]);
            $id = (int)db()->lastInsertId();
        }
        flash('প্রোডাক্ট সেভ হয়েছে ✓'); go(post('next') === 'new' ? 'p=product' : 'p=products');
    }
    if ($do === 'product_del') { db()->prepare("DELETE FROM products WHERE id=?")->execute([(int)post('id')]); flash('প্রোডাক্ট মুছে ফেলা হয়েছে'); go('p=products'); }
    if ($do === 'product_toggle') { db()->prepare("UPDATE products SET active=1-active WHERE id=?")->execute([(int)post('id')]); go('p=products&' . post('back')); }
    if ($do === 'product_quick') {
        foreach ((array)($_POST['q'] ?? []) as $pid => $r) db()->prepare("UPDATE products SET price=?, mrp=?, stock=? WHERE id=?")->execute([max(0, (int)$r['price']), max(0, (int)$r['mrp']), max(0, (int)$r['stock']), (int)$pid]);
        flash('দাম ও স্টক সেভ হয়েছে ✓'); go('p=products&' . post('back'));
    }
    if ($do === 'cat_save') {
        $id = (int)post('id'); $name = post('name');
        if ($name === '') { flash('নাম লিখুন।', 'bad'); go('p=cats'); }
        $img = post('old_image');
        if (!empty($_FILES['image']['name'])) { $f = save_upload($_FILES['image'], 'cat'); if ($f) $img = $f; }
        $cover = post('old_cover');
        if (!empty($_FILES['cover']['name'])) { $f = save_upload($_FILES['cover'], 'cover'); if ($f) $cover = $f; }
        $parent = (int)post('parent_id'); if ($parent === $id) $parent = 0;
        $vals = [$parent, $name, post('name_bn'), $img, (int)post('sort'), chk('in_menu'), chk('on_home'), chk('active')];
        if ($id) db()->prepare("UPDATE categories SET parent_id=?,name=?,name_bn=?,image=?,sort=?,in_menu=?,on_home=?,active=?,cover=? WHERE id=?")->execute([...$vals, $cover, $id]);
        else db()->prepare("INSERT INTO categories(parent_id,name,name_bn,image,sort,in_menu,on_home,active,cover,slug) VALUES(?,?,?,?,?,?,?,?,?,?)")->execute([...$vals, $cover, uniq_slug('categories', $name)]);
        flash('ক্যাটাগরি সেভ হয়েছে ✓'); go('p=cats');
    }
    if ($do === 'cat_del') {
        $id = (int)post('id');
        $n = db()->prepare("SELECT COUNT(*) FROM products WHERE cat_id=?"); $n->execute([$id]);
        $k = db()->prepare("SELECT COUNT(*) FROM categories WHERE parent_id=?"); $k->execute([$id]);
        if ((int)$n->fetchColumn() > 0 || (int)$k->fetchColumn() > 0) flash('এই ক্যাটাগরিতে প্রোডাক্ট বা সাব-ক্যাটাগরি আছে। আগে সেগুলো সরান বা মুছুন।', 'bad');
        else { db()->prepare("DELETE FROM categories WHERE id=?")->execute([$id]); flash('ক্যাটাগরি মুছে ফেলা হয়েছে'); }
        go('p=cats');
    }
    if ($do === 'slide_save') {
        $id = (int)post('id'); $img = post('old_image');
        if (!empty($_FILES['image']['name'])) { $f = save_upload($_FILES['image'], 'slide'); if ($f) $img = $f; }
        if ($img === '') { flash('একটা ছবি দিন।', 'bad'); go('p=slides'); }
        $vals = [post('type') === 'banner' ? 'banner' : 'hero', $img, post('small'), post('big'), post('sub'), post('btn'), post('link'), (int)post('sort'), chk('active')];
        if ($id) db()->prepare("UPDATE slides SET type=?,image=?,small=?,big=?,sub=?,btn=?,link=?,sort=?,active=? WHERE id=?")->execute([...$vals, $id]);
        else db()->prepare("INSERT INTO slides(type,image,small,big,sub,btn,link,sort,active) VALUES(?,?,?,?,?,?,?,?,?)")->execute($vals);
        flash('ব্যানার সেভ হয়েছে ✓'); go('p=slides');
    }
    if ($do === 'slide_del') { db()->prepare("DELETE FROM slides WHERE id=?")->execute([(int)post('id')]); flash('ব্যানার মুছে ফেলা হয়েছে'); go('p=slides'); }
    if ($do === 'order_quick') {
        $id = (int)post('id'); $f = post('field'); $v = post('value'); $ok = false;
        if ($f === 'status' && isset(status_list()[$v])) { db()->prepare("UPDATE orders SET status=?, seen=1 WHERE id=?")->execute([$v, $id]); $ok = true; }
        if ($f === 'paid' && isset(paid_list()[$v])) { db()->prepare("UPDATE orders SET paid=?, seen=1 WHERE id=?")->execute([$v, $id]); $ok = true; }
        header('Content-Type: application/json'); echo json_encode(['ok' => $ok]); exit;
    }
    if ($do === 'orders_bulk') {
        $ids = array_filter(array_map('intval', (array)($_POST['ids'] ?? []))); $v = post('bulk_status');
        if ($ids && isset(status_list()[$v])) { db()->prepare("UPDATE orders SET status=?, seen=1 WHERE id IN (" . implode(',', $ids) . ")")->execute([$v]); flash(bn_num(count($ids)) . 'টি অর্ডারের অবস্থা বদলানো হয়েছে ✓'); }
        else flash('আগে অর্ডার টিক দিন আর অবস্থা বাছুন।', 'bad');
        go('p=orders' . (post('back') !== '' ? '&' . post('back') : ''));
    }
    if ($do === 'order_status') {
        db()->prepare("UPDATE orders SET status=?, seen=1 WHERE id=?")->execute([array_key_exists(post('status'), status_list()) ? post('status') : 'new', (int)post('id')]);
        if (isset(paid_list()[post('paid')])) db()->prepare("UPDATE orders SET paid=? WHERE id=?")->execute([post('paid'), (int)post('id')]);
        flash('অর্ডারের অবস্থা বদলানো হয়েছে ✓'); go('p=order&id=' . (int)post('id'));
    }
    if ($do === 'order_del') { db()->prepare("DELETE FROM orders WHERE id=?")->execute([(int)post('id')]); flash('অর্ডার মুছে ফেলা হয়েছে'); go('p=orders'); }
    if ($do === 'pass') {
        $cur = (string)($_POST['cur'] ?? ''); $n1 = (string)($_POST['n1'] ?? ''); $n2 = (string)($_POST['n2'] ?? '');
        if (!password_verify($cur, S('admin_pass'))) flash('এখনকার পাসওয়ার্ড ভুল।', 'bad');
        elseif (mb_strlen($n1) < 6) flash('নতুন পাসওয়ার্ড কমপক্ষে ৬ অক্ষরের দিন।', 'bad');
        elseif ($n1 !== $n2) flash('দুইবার একই পাসওয়ার্ড লিখুন।', 'bad');
        else { S_set('admin_pass', password_hash($n1, PASSWORD_DEFAULT)); S('__reset'); $_SESSION['admin_h'] = substr(S('admin_pass'), -20); flash('পাসওয়ার্ড বদলানো হয়েছে ✓'); }
        go('p=security');
    }
    if ($do === 'sub_del') { db()->prepare("DELETE FROM subscribers WHERE id=?")->execute([(int)post('id')]); go('p=subs'); }
    go('');
}

// ---------- downloads ----------
if ($P === 'backup') {
    if (!class_exists('ZipArchive')) { header('Content-Type: application/octet-stream'); header('Content-Disposition: attachment; filename="shop-backup-' . date('Y-m-d') . '.db"'); db()->exec('PRAGMA wal_checkpoint(TRUNCATE)'); readfile(ROOT . '/data/shop.db'); exit; }
    db()->exec('PRAGMA wal_checkpoint(TRUNCATE)');
    $tmp = tempnam(sys_get_temp_dir(), 'bk'); $z = new ZipArchive(); $z->open($tmp, ZipArchive::OVERWRITE);
    $z->addFile(ROOT . '/data/shop.db', 'data/shop.db');
    if (is_dir(ROOT . '/uploads')) { $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(ROOT . '/uploads', FilesystemIterator::SKIP_DOTS)); foreach ($it as $f) $z->addFile($f->getPathname(), 'uploads/' . substr($f->getPathname(), strlen(ROOT . '/uploads/'))); }
    $z->close();
    header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="shop-backup-' . date('Y-m-d') . '.zip"'); header('Content-Length: ' . filesize($tmp)); readfile($tmp); @unlink($tmp); exit;
}
if ($P === 'orders_csv' || $P === 'subs_csv') {
    header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="' . ($P === 'subs_csv' ? 'subscribers' : 'orders') . '-' . date('Y-m-d') . '.csv"');
    $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
    if ($P === 'subs_csv') { fputcsv($o, ['Contact', 'Date']); foreach (db()->query("SELECT * FROM subscribers ORDER BY id DESC") as $r) fputcsv($o, [$r['contact'], date('Y-m-d H:i', (int)$r['created'])]); }
    else { fputcsv($o, ['Order', 'Date', 'Name', 'Phone', 'Address', 'Area', 'Items', 'Subtotal', 'Delivery', 'Total', 'Payment', 'TrxID', 'Status']);
        foreach (db()->query("SELECT * FROM orders ORDER BY id DESC") as $r) { $it = json_decode((string)$r['items'], true) ?: []; fputcsv($o, [$r['code'], date('Y-m-d H:i', (int)$r['created']), $r['name'], $r['phone'], $r['address'], $r['area'], implode('; ', array_map(fn($x) => $x['name'] . ($x['size'] ? ' (' . $x['size'] . ')' : '') . ' x' . $x['qty'], $it)), $r['subtotal'], $r['delivery'], $r['total'], $r['payment'], $r['trx'], $r['status']]); } }
    exit;
}

// ---------- layout ----------
$newCount = (int)db()->query("SELECT COUNT(*) FROM orders WHERE status='new'")->fetchColumn();
$menu = [
    'dash' => ['ড্যাশবোর্ড', '<path d="M4 13h6V4H4zM14 20h6v-9h-6zM4 20h6v-3H4zM14 4v3h6V4z"/>'],
    'orders' => ['অর্ডার', '<path d="M5 8h14l-1.2 12H6.2z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/>'],
    'products' => ['প্রোডাক্ট', '<path d="M4 7.5 12 3l8 4.5v9L12 21l-8-4.5z"/><path d="M4 7.5 12 12l8-4.5M12 12v9"/>'],
    'cats' => ['ক্যাটাগরি ও মেনু', '<path d="M4 5h7v6H4zM13 5h7v6h-7zM4 13h7v6H4zM13 13h7v6h-7z"/>'],
    'slides' => ['ব্যানার ও স্লাইডার', '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 16 5-5 4 4 3-3 6 6"/>'],
    'texts' => ['দোকানের তথ্য ও লেখা', '<path d="M4 20h4L19 9l-4-4L4 16z"/><path d="m13 7 4 4"/>'],
    'offers' => ['অফার ব্যাজ ও ডেলিভারি', '<path d="M3 12V4h8l10 10-8 8z"/><circle cx="7.5" cy="8.5" r="1.5"/>'],
    'payment' => ['পেমেন্ট', '<rect x="2.5" y="6" width="19" height="12" rx="2"/><path d="M2.5 10h19"/>'],
    'tracking' => ['ফেসবুক পিক্সেল ও SEO', '<path d="M3 3v18h18"/><path d="m7 15 4-4 3 3 6-6"/>'],
    'subs' => ['সাবস্ক্রাইবার', '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6.5 8.5-6.5"/>'],
    'security' => ['পাসওয়ার্ড ও ব্যাকআপ', '<rect x="5" y="10" width="14" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>'],
];
$cur = in_array($P, ['product'], true) ? 'products' : (in_array($P, ['order'], true) ? 'orders' : $P);
$title = $menu[$cur][0] ?? 'অ্যাডমিন';
?><!doctype html><html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title><?= e($title) ?> | <?= e(S('shop_name')) ?> অ্যাডমিন</title><link rel="stylesheet" href="<?= asset('admin/admin.css') ?>"></head>
<body>
<aside class="side" id="side">
  <div class="sd-h"><a href="<?= $A() ?>" class="sd-logo"><?= e(S('shop_name')) ?><small>অ্যাডমিন প্যানেল</small></a></div>
  <nav>
    <?php foreach ($menu as $k => [$n, $ic]): ?><a href="<?= $A('p=' . $k) ?>" class="<?= $cur === $k ? 'on' : '' ?>"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $ic ?></svg><span><?= $n ?></span><?php if ($k === 'orders' && $newCount): ?><i class="nb"><?= bn_num($newCount) ?></i><?php endif; ?></a><?php endforeach; ?>
  </nav>
  <div class="sd-f"><a href="<?= url() ?>" target="_blank">ওয়েবসাইট দেখুন ↗</a><a href="<?= $A('p=logout') ?>">লগআউট</a></div>
</aside>
<div class="sd-scrim" onclick="document.body.classList.remove('nav-on')"></div>
<div class="main">
  <header class="top"><button class="hb" onclick="document.body.classList.toggle('nav-on')" aria-label="মেনু"><svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button><h1><?= e($title) ?></h1><a class="b b-line b-sm" href="<?= url() ?>" target="_blank">সাইট দেখুন</a></header>
  <div class="cnt">
<?php if ($f = flash()): ?><div class="msg <?= $f[1] ?>"><?= e($f[0]) ?></div><?php endif; ?>
<?php
$csrf = '<input type="hidden" name="csrf" value="' . e(csrf()) . '">';
$tree = []; foreach (categories(true) as $c) if (!(int)$c['parent_id']) { $c['kids'] = []; $tree[$c['id']] = $c; }
foreach (categories(true) as $c) if ((int)$c['parent_id'] && isset($tree[$c['parent_id']])) $tree[$c['parent_id']]['kids'][] = $c;
$catOptions = function (int $sel) use ($tree): string { $h = '<option value="0">— ক্যাটাগরি বাছুন —</option>'; foreach ($tree as $d) { $h .= '<optgroup label="' . e($d['name']) . '"><option value="' . $d['id'] . '"' . ($sel === (int)$d['id'] ? ' selected' : '') . '>' . e($d['name']) . ' (সব)</option>'; foreach ($d['kids'] as $k) $h .= '<option value="' . $k['id'] . '"' . ($sel === (int)$k['id'] ? ' selected' : '') . '>' . e($k['name']) . '</option>'; $h .= '</optgroup>'; } return $h; };
// field helpers for settings pages
$fi = fn(string $k, string $label, string $help = '', string $type = 'text') => '<label class="f"><span>' . $label . '</span><input type="' . $type . '" name="s[' . $k . ']" value="' . e(S($k)) . '">' . ($help ? '<small>' . $help . '</small>' : '') . '</label>';
$ft = fn(string $k, string $label, string $help = '', int $rows = 4) => '<label class="f"><span>' . $label . '</span><textarea name="s[' . $k . ']" rows="' . $rows . '">' . e(S($k)) . '</textarea>' . ($help ? '<small>' . $help . '</small>' : '') . '</label>';
$fc = fn(string $k, string $label) => '<label class="sw"><input type="hidden" name="cb[' . $k . ']" value="1"><input type="checkbox" name="s[' . $k . ']" value="1"' . (S($k) === '1' ? ' checked' : '') . '><i></i><span>' . $label . '</span></label>';
$form = fn(string $inner) => '<form method="post" enctype="multipart/form-data" class="card">' . $csrf . '<input type="hidden" name="do" value="settings">' . $inner . '<div class="sv"><button class="b b-dark">সেভ করুন</button></div></form>';

switch ($P) {
case 'dash':
    $t0 = strtotime('today'); $m0 = strtotime(date('Y-m-01'));
    $q = fn($sql, $a = []) => (function () use ($sql, $a) { $s = db()->prepare($sql); $s->execute($a); return $s->fetchColumn(); })();
    $stats = [
        ['আজকের অর্ডার', bn_num((int)$q("SELECT COUNT(*) FROM orders WHERE created>=?", [$t0]))],
        ['নতুন (দেখা হয়নি)', bn_num($newCount)],
        ['এই মাসের বিক্রি', tkb((int)$q("SELECT COALESCE(SUM(total),0) FROM orders WHERE created>=? AND status NOT IN ('cancelled','returned')", [$m0]))],
        ['মোট প্রোডাক্ট', bn_num((int)$q("SELECT COUNT(*) FROM products"))],
    ];
    $low = db()->query("SELECT id,name,stock FROM products WHERE stock<=5 AND active=1 ORDER BY stock LIMIT 8")->fetchAll();
    $recent = db()->query("SELECT * FROM orders ORDER BY id DESC LIMIT 8")->fetchAll();
    // last 14 days chart
    $days = []; for ($i = 13; $i >= 0; $i--) { $d0 = strtotime("-$i day", $t0); $days[] = [date('j', $d0), (int)$q("SELECT COALESCE(SUM(total),0) FROM orders WHERE created>=? AND created<? AND status NOT IN ('cancelled','returned')", [$d0, $d0 + 86400])]; }
    $mx = max(1, max(array_column($days, 1)));
    ?>
<div class="stats"><?php foreach ($stats as [$l, $v]): ?><div class="stat"><small><?= $l ?></small><b><?= $v ?></b></div><?php endforeach; ?></div>
<div class="g2">
  <div class="card"><h2>গত ১৪ দিনের বিক্রি</h2><div class="chart"><?php foreach ($days as [$d, $v]): ?><div class="bar" title="<?= tkb($v) ?>"><i style="height:<?= max(2, round($v / $mx * 100)) ?>%"></i><small><?= bn_num($d) ?></small></div><?php endforeach; ?></div></div>
  <div class="card"><h2>স্টক কম আছে</h2><?php if (!$low): ?><p class="mut">সব প্রোডাক্টের স্টক ঠিক আছে ✓</p><?php else: ?><ul class="list"><?php foreach ($low as $l): ?><li><a href="<?= $A('p=product&id=' . $l['id']) ?>"><?= e($l['name']) ?></a><b class="<?= $l['stock'] ? 'warn' : 'red' ?>"><?= bn_num($l['stock']) ?>টি</b></li><?php endforeach; ?></ul><?php endif; ?></div>
</div>
<div class="card"><div class="ch"><h2>সাম্প্রতিক অর্ডার</h2><a class="b b-line b-sm" href="<?= $A('p=orders') ?>">সব অর্ডার</a></div>
<?php if (!$recent): ?><p class="mut">এখনো কোনো অর্ডার আসেনি।</p><?php else: ?>
<div class="tw"><table><thead><tr><th>অর্ডার</th><th>কাস্টমার</th><th>মোট</th><th>অবস্থা</th><th>সময়</th></tr></thead><tbody>
<?php foreach ($recent as $o): ?><tr class="<?= $o['status'] === 'new' ? 'nw' : '' ?>" onclick="location.href='<?= $A('p=order&id=' . $o['id']) ?>'"><td><b>#<?= e($o['code']) ?></b></td><td><?= e($o['name']) ?><small><?= e($o['phone']) ?></small></td><td><?= tkb($o['total']) ?></td><td><span class="st st-<?= e($o['status']) ?>"><?= status_list()[$o['status']] ?? $o['status'] ?></span></td><td><small><?= date('d M, h:i A', (int)$o['created']) ?></small></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?></div>
<div class="quick">
  <a class="b b-dark" href="<?= $A('p=product') ?>">+ নতুন প্রোডাক্ট</a>
  <a class="b b-line" href="<?= $A('p=cats') ?>">+ নতুন ক্যাটাগরি</a>
  <a class="b b-line" href="<?= $A('p=slides') ?>">ব্যানার বদলান</a>
</div>
<?php
    break;

case 'orders':
    $sf = (string)($_GET['s'] ?? ''); $qq = trim((string)($_GET['q'] ?? ''));
    $w = '1'; $a = [];
    if ($sf !== '' && isset(status_list()[$sf])) { $w .= ' AND status=?'; $a[] = $sf; }
    if ($qq !== '') { $w .= ' AND (code LIKE ? OR name LIKE ? OR phone LIKE ?)'; array_push($a, "%$qq%", "%$qq%", "%$qq%"); }
    $st = db()->prepare("SELECT * FROM orders WHERE $w ORDER BY id DESC LIMIT 300"); $st->execute($a); $rows = $st->fetchAll();
    $counts = []; foreach (db()->query("SELECT status, COUNT(*) n FROM orders GROUP BY status") as $r) $counts[$r['status']] = (int)$r['n'];
    ?>
<div class="tabs"><a href="<?= $A('p=orders') ?>" class="<?= $sf === '' ? 'on' : '' ?>">সব (<?= bn_num(array_sum($counts)) ?>)</a><?php foreach (status_list() as $k => $v): ?><a href="<?= $A('p=orders&s=' . $k) ?>" class="<?= $sf === $k ? 'on' : '' ?>"><?= $v ?> (<?= bn_num($counts[$k] ?? 0) ?>)</a><?php endforeach; ?></div>
<div class="card">
  <div class="ch"><form class="srch" method="get"><input type="hidden" name="p" value="orders"><?php if ($sf): ?><input type="hidden" name="s" value="<?= e($sf) ?>"><?php endif; ?><input name="q" value="<?= e($qq) ?>" placeholder="অর্ডার নম্বর, নাম বা মোবাইল দিয়ে খুঁজুন"><button class="b b-dark b-sm">খুঁজুন</button></form><a class="b b-line b-sm" href="<?= $A('p=orders_csv') ?>">Excel (CSV) ডাউনলোড</a></div>
  <?php if (!$rows): ?><p class="mut">কোনো অর্ডার নেই।</p><?php else:
    // delivery success rate per phone, from this shop's own past orders
    $rate = [];
    foreach (db()->query("SELECT phone, SUM(status='delivered') d, SUM(status IN ('delivered','returned','cancelled')) f FROM orders GROUP BY phone") as $r) $rate[$r['phone']] = [(int)$r['d'], (int)$r['f']];
    $back = http_build_query(array_filter(['s' => $sf, 'q' => $qq]));
  ?>
  <form method="post" class="ol" data-ol><?= $csrf ?><input type="hidden" name="do" value="orders_bulk"><input type="hidden" name="back" value="<?= e($back) ?>">
  <div class="ol-bar"><label class="ol-all"><input type="checkbox" data-all> সব বাছুন</label><span class="ol-sel" data-selc></span><select name="bulk_status"><option value="">টিক দেওয়াগুলোর অবস্থা…</option><?php foreach (status_list() as $k => $v): ?><option value="<?= $k ?>"><?= $v ?></option><?php endforeach; ?></select><button class="b b-dark b-sm">বদলান</button></div>
  <?php foreach ($rows as $o):
    $it = json_decode((string)$o['items'], true) ?: [];
    $first = $it[0] ?? []; $more = count($it) - 1;
    $tel = preg_replace('~\D~', '', $o['phone']); $wa = (str_starts_with($tel, '0') ? '88' . $tel : $tel);
    [$dd, $ff] = $rate[$o['phone']] ?? [0, 0]; $pc = $ff ? (int)round($dd * 100 / $ff) : -1;
    $pay = strtoupper((string)$o['payment']); $paid = (string)($o['paid'] ?? 'due') ?: 'due';
    $view = $A('p=order&id=' . $o['id']);
    $cour = $o['name'] . "\n" . $o['phone'] . "\n" . preg_replace('~\s+~', ' ', $o['address']) . "\n" . ($paid === 'paid' ? 'Paid, collect ৳0' : 'COD ৳' . number_format((float)$o['total'])) . "\nOrder #" . $o['code'];
  ?>
  <div class="or<?= $o['status'] === 'new' && !$o['seen'] ? ' nw' : '' ?>">
    <label class="o-ck"><input type="checkbox" name="ids[]" value="<?= (int)$o['id'] ?>" aria-label="বাছুন"></label>
    <a class="o-id" href="<?= $view ?>"><?= e($o['code']) ?><small>#<?= (int)$o['id'] ?></small></a>
    <a class="o-im" href="<?= $view ?>"><?php if (!empty($first['img'])): ?><img src="<?= e(img_s($first['img'])) ?>" alt="" width="64" height="64" loading="lazy"><?php endif; ?><?php if ($more > 0): ?><i>+<?= bn_num($more) ?></i><?php endif; ?></a>
    <div class="o-cu"><b><?= e($o['name']) ?></b><span class="o-ad"><svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M12 2a7 7 0 0 0-7 7c0 5 7 13 7 13s7-8 7-13a7 7 0 0 0-7-7zm0 9.5A2.5 2.5 0 1 1 12 6a2.5 2.5 0 0 1 0 5.5z"/></svg><?= e(preg_replace('~\s+~', ' ', $o['address'])) ?></span><small class="o-it"><?= e(implode(', ', array_map(fn($x) => $x['name'] . ($x['size'] ? ' (' . $x['size'] . ')' : '') . ' ×' . $x['qty'], $it))) ?></small></div>
    <div class="o-ph"><b><?= e($o['phone']) ?></b><span><a class="o-wa" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><path d="M3.5 20.5l1.3-4A8.5 8.5 0 1 1 8 19.6z"/></svg>Chat</a><a class="o-call" href="tel:<?= e($tel) ?>"><svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor"><path d="M6.6 10.8a15.1 15.1 0 0 0 6.6 6.6l2.2-2.2a1 1 0 0 1 1-.25 11.4 11.4 0 0 0 3.6.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1c0 1.25.2 2.45.57 3.57a1 1 0 0 1-.25 1z"/></svg>Call</a></span><em class="o-rt <?= $pc < 0 ? 'rt-n' : ($pc >= 80 ? 'rt-g' : ($pc >= 50 ? 'rt-m' : 'rt-b')) ?>" title="এই নম্বরের আগের অর্ডার কতটা ডেলিভারি হয়েছে"><?= $pc < 0 ? 'নতুন কাস্টমার' : bn_num($pc) . '% (' . bn_num($dd) . '/' . bn_num($ff) . ')' ?></em></div>
    <div class="o-am"><b><?= tkb($o['total']) ?></b><span class="o-pm"><?= e($pay) ?></span><select data-q="paid" data-id="<?= (int)$o['id'] ?>" aria-label="পেমেন্ট"><?php foreach (paid_list() as $k => $v): ?><option value="<?= $k ?>"<?= $paid === $k ? ' selected' : '' ?>><?= $v ?><?= $k === 'due' ? ' (' . e($pay) . ')' : '' ?></option><?php endforeach; ?></select></div>
    <div class="o-dt"><span><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/></svg><?= date('d M, Y', (int)$o['created']) ?></span><span><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg><?= date('h:i A', (int)$o['created']) ?></span></div>
    <div class="o-st"><span class="st st-<?= e($o['status']) ?>" data-stb><?= status_list()[$o['status']] ?? e($o['status']) ?></span><select class="st-<?= e($o['status']) ?>" data-q="status" data-id="<?= (int)$o['id'] ?>" aria-label="অবস্থা"><?php foreach (status_list() as $k => $v): ?><option value="<?= $k ?>"<?= $o['status'] === $k ? ' selected' : '' ?>><?= $v ?></option><?php endforeach; ?></select></div>
    <div class="o-ac"><a class="ob" href="<?= $view ?>" title="দেখুন" aria-label="দেখুন"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg></a><button type="button" class="ob ob-g" data-courier="<?= e($cour) ?>" title="কুরিয়ারের তথ্য কপি" aria-label="কুরিয়ার"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 6h13v10H1zM14 9h4l4 4v3h-8z"/><circle cx="6" cy="18" r="2" fill="#fff"/><circle cx="18" cy="18" r="2" fill="#fff"/></svg></button><a class="ob" href="<?= $A('p=order&id=' . $o['id'] . '&print=1') ?>" title="প্রিন্ট" aria-label="প্রিন্ট"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V3h12v6M6 18H4v-7h16v7h-2M7 14h10v7H7z"/></svg></a></div>
  </div>
  <?php endforeach; ?>
  </form>
  <div class="otoast" data-otoast hidden></div>
  <script>
  (function(){
    var box=document.querySelector('[data-ol]'); if(!box) return;
    var csrf=box.querySelector('[name=csrf]').value, t=document.querySelector('[data-otoast]'), tm;
    function toast(m){t.textContent=m;t.hidden=false;clearTimeout(tm);tm=setTimeout(function(){t.hidden=true;},2600);}
    var labels=<?= json_encode(status_list(), JSON_UNESCAPED_UNICODE) ?>;
    box.querySelectorAll('select[data-q]').forEach(function(s){ s.addEventListener('change',function(){
      var fd=new FormData(); fd.append('csrf',csrf); fd.append('do','order_quick'); fd.append('id',s.dataset.id); fd.append('field',s.dataset.q); fd.append('value',s.value);
      s.disabled=true;
      fetch(location.pathname+location.search,{method:'POST',body:fd,credentials:'same-origin'}).then(function(r){return r.json();}).then(function(d){
        s.disabled=false; if(!d.ok){toast('সেভ হয়নি, পেজ রিফ্রেশ করে আবার চেষ্টা করুন');return;}
        if(s.dataset.q==='status'){var b=s.parentNode.querySelector('[data-stb]');b.className='st st-'+s.value;s.className='st-'+s.value;b.textContent=labels[s.value];s.closest('.or').classList.remove('nw');}
        toast('সেভ হয়েছে ✓');
      }).catch(function(){s.disabled=false;toast('ইন্টারনেট সমস্যা, আবার চেষ্টা করুন');});
    });});
    var all=box.querySelector('[data-all]'), sc=box.querySelector('[data-selc]');
    function cnt(){var n=box.querySelectorAll('[name="ids[]"]:checked').length;sc.textContent=n?n+'টি বাছা':'';}
    all.addEventListener('change',function(){box.querySelectorAll('[name="ids[]"]').forEach(function(c){c.checked=all.checked;});cnt();});
    box.addEventListener('change',function(e){if(e.target.name==='ids[]')cnt();});
    box.querySelectorAll('[data-courier]').forEach(function(b){b.addEventListener('click',function(){
      var txt=b.dataset.courier, done=function(){toast('কুরিয়ারের তথ্য কপি হয়েছে, Steadfast/Pathao তে পেস্ট করুন');};
      if(navigator.clipboard&&window.isSecureContext){navigator.clipboard.writeText(txt).then(done,function(){prompt('কপি করুন:',txt);});}
      else{var ta=document.createElement('textarea');ta.value=txt;document.body.appendChild(ta);ta.select();try{document.execCommand('copy');done();}catch(e){prompt('কপি করুন:',txt);}ta.remove();}
    });});
  })();
  </script>
  <?php endif; ?>
</div>
<?php
    break;

case 'order':
    $st = db()->prepare("SELECT * FROM orders WHERE id=?"); $st->execute([(int)($_GET['id'] ?? 0)]); $o = $st->fetch();
    if (!$o) { echo '<div class="card">অর্ডার পাওয়া যায়নি।</div>'; break; }
    if (!$o['seen']) db()->prepare("UPDATE orders SET seen=1 WHERE id=?")->execute([$o['id']]);
    $it = json_decode((string)$o['items'], true) ?: [];
    $tel = preg_replace('~[^\d+]~', '', $o['phone']);
    ?>
<p><a href="<?= $A('p=orders') ?>">← সব অর্ডার</a></p>
<div class="g2 inv">
  <div class="card">
    <div class="ch"><h2>অর্ডার #<?= e($o['code']) ?></h2><span class="st st-<?= e($o['status']) ?>"><?= status_list()[$o['status']] ?? '' ?></span></div>
    <p class="mut"><?= date('d M Y, h:i A', (int)$o['created']) ?></p>
    <div class="tw"><table><thead><tr><th></th><th>প্রোডাক্ট</th><th>সাইজ</th><th>পরিমাণ</th><th>দাম</th></tr></thead><tbody>
    <?php foreach ($it as $x): ?><tr><td><img src="<?= e(img_s($x['img'] ?? '')) ?>" alt="" width="44" height="55" class="th"></td><td><?= e($x['name']) ?></td><td><?= e($x['size'] ?: '—') ?></td><td><?= bn_num($x['qty']) ?></td><td><?= tkb($x['price'] * $x['qty']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="tot"><p><span>সাবটোটাল</span><b><?= tkb($o['subtotal']) ?></b></p><p><span>ডেলিভারি (<?= $o['area'] === 'outside' ? 'ঢাকার বাইরে' : 'ঢাকার ভিতরে' ?>)</span><b><?= tkb($o['delivery']) ?></b></p><p class="big"><span>মোট</span><b><?= tkb($o['total']) ?></b></p></div>
  </div>
  <div>
    <div class="card"><h2>কাস্টমার</h2>
      <p><b><?= e($o['name']) ?></b></p>
      <p><a href="tel:<?= e($tel) ?>" class="b b-line b-sm">📞 <?= e($o['phone']) ?></a></p>
      <p><?= nl2br(e($o['address'])) ?></p>
      <?php if ($o['note'] !== ''): ?><p class="note">নোট: <?= e($o['note']) ?></p><?php endif; ?>
      <p>পেমেন্ট: <b><?= e(strtoupper($o['payment'])) ?></b><?= $o['trx'] !== '' ? ' — TrxID: <b>' . e($o['trx']) . '</b>' : '' ?></p>
    </div>
    <form class="card noprint" method="post"><?= $csrf ?><input type="hidden" name="do" value="order_status"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>">
      <h2>অবস্থা বদলান</h2>
      <div class="stbtn"><?php foreach (status_list() as $k => $v): ?><label><input type="radio" name="status" value="<?= $k ?>"<?= $o['status'] === $k ? ' checked' : '' ?>><span class="st st-<?= $k ?>"><?= $v ?></span></label><?php endforeach; ?></div>
      <h2>পেমেন্ট</h2>
      <div class="stbtn"><?php foreach (paid_list() as $k => $v): ?><label><input type="radio" name="paid" value="<?= $k ?>"<?= (($o['paid'] ?? 'due') ?: 'due') === $k ? ' checked' : '' ?>><span class="st"><?= $v ?></span></label><?php endforeach; ?></div>
      <button class="b b-dark b-full">সেভ করুন</button>
    </form><?php if (!empty($_GET['print'])): ?><script>window.addEventListener('load',function(){setTimeout(function(){window.print();},300);});</script><?php endif; ?>
    <div class="card noprint row"><button class="b b-line" onclick="window.print()">ইনভয়েস প্রিন্ট</button>
      <form method="post" onsubmit="return confirm('এই অর্ডার একেবারে মুছে ফেলবেন?')"><?= $csrf ?><input type="hidden" name="do" value="order_del"><input type="hidden" name="id" value="<?= (int)$o['id'] ?>"><button class="b b-red">অর্ডার মুছুন</button></form></div>
  </div>
</div>
<?php
    break;

case 'products':
    $qq = trim((string)($_GET['q'] ?? '')); $cf = (int)($_GET['cat'] ?? 0);
    $w = '1'; $a = [];
    if ($qq !== '') { $w .= ' AND p.name LIKE ?'; $a[] = "%$qq%"; }
    if ($cf) { $w .= ' AND (p.cat_id=? OR c.parent_id=?)'; array_push($a, $cf, $cf); }
    $st = db()->prepare("SELECT p.*, c.name cat_name FROM products p LEFT JOIN categories c ON c.id=p.cat_id WHERE $w ORDER BY p.id DESC"); $st->execute($a); $rows = $st->fetchAll();
    $back = http_build_query(array_filter(['q' => $qq, 'cat' => $cf ?: null]));
    ?>
<div class="card">
  <div class="ch">
    <form class="srch" method="get"><input type="hidden" name="p" value="products"><input name="q" value="<?= e($qq) ?>" placeholder="প্রোডাক্টের নাম লিখে খুঁজুন"><select name="cat" onchange="this.form.submit()"><?= str_replace('— ক্যাটাগরি বাছুন —', 'সব ক্যাটাগরি', $catOptions($cf)) ?></select><button class="b b-dark b-sm">খুঁজুন</button></form>
    <a class="b b-dark" href="<?= $A('p=product') ?>">+ নতুন প্রোডাক্ট</a>
  </div>
  <p class="mut">মোট <?= bn_num(count($rows)) ?>টি প্রোডাক্ট। দাম আর স্টক এখানেই বদলে নিচের "সেভ" চাপুন।</p>
  <form method="post"><?= $csrf ?><input type="hidden" name="do" value="product_quick"><input type="hidden" name="back" value="<?= e($back) ?>">
  <div class="tw"><table class="pt"><thead><tr><th></th><th>নাম</th><th>দাম ৳</th><th>আগের দাম ৳</th><th>স্টক</th><th>দেখাবে?</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $p): $im = pimages($p); ?>
  <tr class="<?= $p['active'] ? '' : 'off' ?>"><td><img class="th" src="<?= e(img_s($im[0] ?? '')) ?>" alt="" width="44" height="55" loading="lazy"></td>
  <td><a href="<?= $A('p=product&id=' . $p['id']) ?>"><b><?= e($p['name']) ?></b></a><small><?= e($p['cat_name'] ?? 'ক্যাটাগরি নেই') ?><?= $p['badge'] ? ' · ' . e($p['badge']) : '' ?><?= $p['free_delivery'] ? ' · ফ্রি ডেলিভারি' : '' ?></small></td>
  <td><input class="qn" type="number" name="q[<?= $p['id'] ?>][price]" value="<?= (int)$p['price'] ?>"></td>
  <td><input class="qn" type="number" name="q[<?= $p['id'] ?>][mrp]" value="<?= (int)$p['mrp'] ?>"></td>
  <td><input class="qn qs" type="number" name="q[<?= $p['id'] ?>][stock]" value="<?= (int)$p['stock'] ?>"></td>
  <td><button class="tg <?= $p['active'] ? 'on' : '' ?>" form="tg<?= $p['id'] ?>" title="চালু/বন্ধ"><i></i></button></td>
  <td><a class="b b-line b-sm" href="<?= $A('p=product&id=' . $p['id']) ?>">এডিট</a></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
  <div class="sv sticky"><button class="b b-dark">দাম ও স্টক সেভ করুন</button></div>
  </form>
  <?php foreach ($rows as $p): ?><form id="tg<?= $p['id'] ?>" method="post" hidden><?= $csrf ?><input type="hidden" name="do" value="product_toggle"><input type="hidden" name="id" value="<?= $p['id'] ?>"><input type="hidden" name="back" value="<?= e($back) ?>"></form><?php endforeach; ?>
</div>
<?php
    break;

case 'product':
    $id = (int)($_GET['id'] ?? 0); $p = ['id' => 0, 'name' => '', 'cat_id' => 0, 'price' => '', 'mrp' => '', 'images' => '[]', 'sizes' => 'S, M, L, XL, XXL', 'colors' => '', 'description' => '', 'badge' => '', 'free_delivery' => 0, 'stock' => 20, 'new_arrival' => 1, 'sort' => 0, 'active' => 1, 'slug' => ''];
    if ($id) { $s = db()->prepare("SELECT * FROM products WHERE id=?"); $s->execute([$id]); $p = $s->fetch() ?: $p; }
    $im = pimages($p);
    ?>
<p><a href="<?= $A('p=products') ?>">← সব প্রোডাক্ট</a><?php if ($p['slug']): ?> · <a href="<?= url('p/' . $p['slug']) ?>" target="_blank">সাইটে দেখুন ↗</a><?php endif; ?></p>
<form method="post" enctype="multipart/form-data" class="g2 pf"><?= $csrf ?><input type="hidden" name="do" value="product_save"><input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
  <div class="card">
    <h2><?= $id ? 'প্রোডাক্ট এডিট' : 'নতুন প্রোডাক্ট' ?></h2>
    <label class="f"><span>প্রোডাক্টের নাম *</span><input name="name" value="<?= e($p['name']) ?>" required placeholder="যেমন: Black Premium Hoodie"></label>
    <label class="f"><span>ক্যাটাগরি *</span><select name="cat_id" required><?= $catOptions((int)$p['cat_id']) ?></select></label>
    <div class="g3">
      <label class="f"><span>বিক্রির দাম ৳ *</span><input type="number" name="price" value="<?= e((string)$p['price']) ?>" required min="0"></label>
      <label class="f"><span>আগের দাম ৳</span><input type="number" name="mrp" value="<?= e((string)$p['mrp']) ?>" min="0"><small>দিলে কেটে দেখাবে আর % ছাড় নিজে হিসাব হবে</small></label>
      <label class="f"><span>স্টক (কয়টা আছে)</span><input type="number" name="stock" value="<?= (int)$p['stock'] ?>" min="0"></label>
    </div>
    <label class="f"><span>সাইজ (কমা দিয়ে)</span><input name="sizes" value="<?= e($p['sizes']) ?>" placeholder="S, M, L, XL"><small>সাইজ না থাকলে খালি রাখুন (যেমন ব্যাগ, ঘড়ি)</small></label>
    <div class="chips" data-fill="sizes"><button type="button" data-v="S, M, L, XL, XXL">S–XXL</button><button type="button" data-v="M, L, XL, XXL">M–XXL</button><button type="button" data-v="28, 30, 32, 34, 36">প্যান্ট 28–36</button><button type="button" data-v="39, 40, 41, 42, 43, 44">জুতা 39–44</button><button type="button" data-v="2-3 Y, 4-5 Y, 6-7 Y">বাচ্চা</button><button type="button" data-v="">কোনো সাইজ নেই</button></div>
    <label class="f"><span>রং</span><input name="colors" value="<?= e($p['colors']) ?>" placeholder="যেমন: Black, Maroon"></label>
    <label class="f"><span>বিবরণ</span><textarea name="description" rows="6" placeholder="কাপড়, ফিট, যত্ন কিভাবে নেবেন..."><?= e($p['description']) ?></textarea></label>
  </div>
  <div>
    <div class="card">
      <h2>ছবি</h2>
      <p class="mut">প্রথম ছবিটা মূল ছবি। অন্য ছবিকে মূল করতে "মূল" চাপুন। পরিষ্কার, বড় ছবি দিন (লম্বা ৪:৫ মাপ সবচেয়ে ভালো)।</p>
      <div class="imgs">
        <?php foreach ($im as $i => $x): ?><label class="im"><img src="<?= e(img_s($x)) ?>" alt=""><span class="im-a"><label><input type="checkbox" name="keep[]" value="<?= e($x) ?>" checked> রাখুন</label><label><input type="radio" name="main_img" value="<?= e($x) ?>"<?= $i === 0 ? ' checked' : '' ?>> মূল</label></span></label><?php endforeach; ?>
      </div>
      <label class="up"><input type="file" name="imgs[]" accept="image/*" multiple data-preview><span>+ ছবি যোগ করুন (একসাথে কয়েকটা দিতে পারবেন)</span></label>
      <div class="imgs" data-previews></div>
    </div>
    <div class="card">
      <h2>ব্যাজ ও অফার</h2>
      <label class="f"><span>ব্যাজ লেখা (ছবির উপরে দেখাবে)</span><input name="badge" value="<?= e($p['badge']) ?>" placeholder="যেমন: New, Best Seller, Hot Deal"></label>
      <div class="chips" data-fill="badge"><button type="button" data-v="New">New</button><button type="button" data-v="Best Seller">Best Seller</button><button type="button" data-v="Hot Deal">Hot Deal</button><button type="button" data-v="Limited Stock">Limited Stock</button><button type="button" data-v="Trending">Trending</button><button type="button" data-v="">কোনো ব্যাজ নেই</button></div>
      <label class="sw"><input type="checkbox" name="free_delivery" value="1"<?= $p['free_delivery'] ? ' checked' : '' ?>><i></i><span>ফ্রি ডেলিভারি (এই প্রোডাক্ট থাকলে ডেলিভারি চার্জ লাগবে না)</span></label>
      <label class="sw"><input type="checkbox" name="new_arrival" value="1"<?= $p['new_arrival'] ? ' checked' : '' ?>><i></i><span>হোমপেজের "New Arrivals" এ দেখাবে</span></label>
      <label class="sw"><input type="checkbox" name="active" value="1"<?= $p['active'] ? ' checked' : '' ?>><i></i><span>সাইটে দেখাবে (বন্ধ করলে লুকানো থাকবে)</span></label>
      <label class="f"><span>সাজানোর নম্বর</span><input type="number" name="sort" value="<?= (int)$p['sort'] ?>"><small>ছোট নম্বর আগে দেখাবে</small></label>
    </div>
    <div class="card row">
      <button class="b b-dark" name="next" value="list">সেভ করুন</button>
      <button class="b b-line" name="next" value="new">সেভ করে আরেকটা যোগ করুন</button>
    </div>
  </div>
</form>
<?php if ($id): ?><form method="post" class="card row" onsubmit="return confirm('এই প্রোডাক্ট একেবারে মুছে ফেলবেন?')"><?= $csrf ?><input type="hidden" name="do" value="product_del"><input type="hidden" name="id" value="<?= $id ?>"><span class="mut">প্রোডাক্ট মুছে ফেলতে চাইলে:</span><button class="b b-red">প্রোডাক্ট মুছুন</button></form><?php endif; ?>
<?php
    break;

case 'cats':
    $edit = null; if (!empty($_GET['id'])) { $s = db()->prepare("SELECT * FROM categories WHERE id=?"); $s->execute([(int)$_GET['id']]); $edit = $s->fetch() ?: null; }
    $pc = []; foreach (db()->query("SELECT cat_id, COUNT(*) n FROM products GROUP BY cat_id") as $r) $pc[(int)$r['cat_id']] = (int)$r['n'];
    $e = $edit ?: ['id' => 0, 'parent_id' => (int)($_GET['parent'] ?? 0), 'name' => '', 'name_bn' => '', 'image' => '', 'cover' => '', 'sort' => 0, 'in_menu' => 1, 'on_home' => 1, 'active' => 1];
    ?>
<div class="g2 cg">
  <div class="card">
    <div class="ch"><h2>মেনুর বিভাগ ও কালেকশন</h2></div>
    <p class="mut">বড় বিভাগগুলো (যেমন Menswear) উপরের কালো মেনুতে দেখায়। মাউস রাখলে তার ভিতরের কালেকশনগুলো (যেমন Hoodie) ড্রপডাউনে আসে।</p>
    <?php foreach ($tree as $d): ?>
    <div class="cat-d">
      <div class="cat-r dept"><img src="<?= e(img_s($d['image'])) ?>" alt="" class="th"><b><?= e($d['name']) ?></b><?= $d['active'] ? '' : '<span class="st st-cancelled">বন্ধ</span>' ?><span class="sp"></span><a class="b b-line b-sm" href="<?= $A('p=cats&parent=' . $d['id']) ?>#cf">+ কালেকশন</a><a class="b b-line b-sm" href="<?= $A('p=cats&id=' . $d['id']) ?>#cf">এডিট</a></div>
      <?php foreach ($d['kids'] as $k): ?><div class="cat-r"><img src="<?= e(img_s($k['image'])) ?>" alt="" class="th"><span><?= e($k['name']) ?> <small>(<?= bn_num($pc[$k['id']] ?? 0) ?>টি প্রোডাক্ট<?= $k['on_home'] ? ', হোমপেজে সারি' : '' ?>)</small></span><?= $k['active'] ? '' : '<span class="st st-cancelled">বন্ধ</span>' ?><span class="sp"></span><a class="b b-line b-sm" href="<?= $A('p=cats&id=' . $k['id']) ?>#cf">এডিট</a></div><?php endforeach; ?>
    </div>
    <?php endforeach; ?>
  </div>
  <form class="card" id="cf" method="post" enctype="multipart/form-data"><?= $csrf ?><input type="hidden" name="do" value="cat_save"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><input type="hidden" name="old_image" value="<?= e($e['image']) ?>"><input type="hidden" name="old_cover" value="<?= e($e['cover'] ?? '') ?>">
    <h2><?= $e['id'] ? 'এডিট: ' . e($e['name']) : 'নতুন ক্যাটাগরি / কালেকশন' ?></h2>
    <label class="f"><span>নাম *</span><input name="name" value="<?= e($e['name']) ?>" required placeholder="যেমন: Panjabi"></label>
    <label class="f"><span>কোথায় থাকবে?</span><select name="parent_id"><option value="0">বড় বিভাগ (উপরের মেনুতে)</option><?php foreach ($tree as $d) if ((int)$d['id'] !== (int)$e['id']) echo '<option value="' . $d['id'] . '"' . ((int)$e['parent_id'] === (int)$d['id'] ? ' selected' : '') . '>' . e($d['name']) . ' এর ভিতরে</option>'; ?></select></label>
    <label class="f"><span>বাংলা নাম (নিজের জন্য, ঐচ্ছিক)</span><input name="name_bn" value="<?= e((string)$e['name_bn']) ?>"></label>
    <div class="f"><span>ছবি</span><?php if ($e['image']): ?><img src="<?= e(img_s($e['image'])) ?>" alt="" class="cprev"><?php endif; ?><label class="up"><input type="file" name="image" accept="image/*"><span><?= $e['image'] ? 'ছবি বদলান' : '+ ছবি দিন' ?></span></label></div>
    <?php if (!(int)$e['parent_id']): ?><div class="f"><span>হোমপেজের বড় ছবি <small>(খাড়া ছবি ভালো দেখায়)</small></span><?php if (!empty($e['cover'])): ?><img src="<?= e(img_s($e['cover'])) ?>" alt="" class="cprev"><?php endif; ?><label class="up"><input type="file" name="cover" accept="image/*"><span><?= !empty($e['cover']) ? 'বড় ছবি বদলান' : '+ বড় ছবি দিন' ?></span></label></div><?php endif; ?>
    <label class="f"><span>সাজানোর নম্বর</span><input type="number" name="sort" value="<?= (int)$e['sort'] ?>"><small>ছোট নম্বর আগে</small></label>
    <label class="sw"><input type="checkbox" name="in_menu" value="1"<?= $e['in_menu'] ? ' checked' : '' ?>><i></i><span>মেনুতে দেখাবে</span></label>
    <label class="sw"><input type="checkbox" name="on_home" value="1"<?= $e['on_home'] ? ' checked' : '' ?>><i></i><span>হোমপেজে দেখাবে (বিভাগ হলে ছবির সারি, কালেকশন হলে প্রোডাক্টের সারি)</span></label>
    <label class="sw"><input type="checkbox" name="active" value="1"<?= $e['active'] ? ' checked' : '' ?>><i></i><span>চালু</span></label>
    <div class="row"><button class="b b-dark">সেভ করুন</button><?php if ($e['id']): ?><a class="b b-line" href="<?= $A('p=cats') ?>">বাতিল</a><?php endif; ?></div>
  </form>
  <?php if ($e['id']): ?><form method="post" class="card row" onsubmit="return confirm('মুছে ফেলবেন?')"><?= $csrf ?><input type="hidden" name="do" value="cat_del"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><span class="mut">খালি ক্যাটাগরি মুছতে পারবেন:</span><button class="b b-red">মুছুন</button></form><?php endif; ?>
</div>
<?php
    break;

case 'slides':
    $edit = null; if (!empty($_GET['id'])) { $s = db()->prepare("SELECT * FROM slides WHERE id=?"); $s->execute([(int)$_GET['id']]); $edit = $s->fetch() ?: null; }
    $e = $edit ?: ['id' => 0, 'type' => (string)($_GET['type'] ?? 'hero'), 'image' => '', 'small' => '', 'big' => '', 'sub' => '', 'btn' => 'Shop now', 'link' => 'shop', 'sort' => 0, 'active' => 1];
    $all = db()->query("SELECT * FROM slides ORDER BY type DESC, sort, id")->fetchAll();
    ?>
<div class="g2 cg">
  <div class="card">
    <h2>উপরের বড় স্লাইডার</h2><p class="mut">পিসিতে পাশাপাশি ২টা দেখায়, ফোনে ১টা করে। ছবি চওড়া (৪:৩) হলে ভালো।</p>
    <?php foreach ($all as $s) if ($s['type'] === 'hero'): ?><div class="sl"><img src="<?= e(img_s($s['image'])) ?>" alt=""><div><b><?= e($s['big']) ?></b><small><?= e($s['small']) ?> · <?= e($s['link']) ?></small></div><?= $s['active'] ? '' : '<span class="st st-cancelled">বন্ধ</span>' ?><a class="b b-line b-sm" href="<?= $A('p=slides&id=' . $s['id']) ?>#sf">এডিট</a></div><?php endif; ?>
    <h2 style="margin-top:22px">মাঝের প্রোমো ব্যানার</h2><p class="mut">প্রোডাক্টের সারির মাঝে বড় ব্যানার। খুব চওড়া ছবি দিন (১৬০০×৬০০)।</p>
    <?php foreach ($all as $s) if ($s['type'] === 'banner'): ?><div class="sl"><img src="<?= e(img_s($s['image'])) ?>" alt=""><div><b><?= e($s['big']) ?></b><small><?= e($s['small']) ?> · <?= e($s['link']) ?></small></div><?= $s['active'] ? '' : '<span class="st st-cancelled">বন্ধ</span>' ?><a class="b b-line b-sm" href="<?= $A('p=slides&id=' . $s['id']) ?>#sf">এডিট</a></div><?php endif; ?>
    <div class="row" style="margin-top:14px"><a class="b b-dark b-sm" href="<?= $A('p=slides&type=hero') ?>#sf">+ নতুন স্লাইড</a><a class="b b-line b-sm" href="<?= $A('p=slides&type=banner') ?>#sf">+ নতুন প্রোমো ব্যানার</a></div>
  </div>
  <form class="card" id="sf" method="post" enctype="multipart/form-data"><?= $csrf ?><input type="hidden" name="do" value="slide_save"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><input type="hidden" name="old_image" value="<?= e($e['image']) ?>"><input type="hidden" name="old_cover" value="<?= e($e['cover'] ?? '') ?>">
    <h2><?= $e['id'] ? 'এডিট' : 'নতুন' ?> <?= $e['type'] === 'banner' ? 'প্রোমো ব্যানার' : 'স্লাইড' ?></h2>
    <label class="f"><span>ধরন</span><select name="type"><option value="hero"<?= $e['type'] === 'hero' ? ' selected' : '' ?>>উপরের বড় স্লাইডার</option><option value="banner"<?= $e['type'] === 'banner' ? ' selected' : '' ?>>মাঝের প্রোমো ব্যানার</option></select></label>
    <div class="f"><span>ছবি *</span><?php if ($e['image']): ?><img src="<?= e(img_s($e['image'])) ?>" alt="" class="cprev wide"><?php endif; ?><label class="up"><input type="file" name="image" accept="image/*"><span><?= $e['image'] ? 'ছবি বদলান' : '+ ছবি দিন' ?></span></label></div>
    <?php if (!(int)$e['parent_id']): ?><div class="f"><span>হোমপেজের বড় ছবি <small>(খাড়া ছবি ভালো দেখায়)</small></span><?php if (!empty($e['cover'])): ?><img src="<?= e(img_s($e['cover'])) ?>" alt="" class="cprev"><?php endif; ?><label class="up"><input type="file" name="cover" accept="image/*"><span><?= !empty($e['cover']) ? 'বড় ছবি বদলান' : '+ বড় ছবি দিন' ?></span></label></div><?php endif; ?>
    <label class="f"><span>ছোট লেখা (হাতের লেখার মতো দেখায়)</span><input name="small" value="<?= e($e['small']) ?>" placeholder="যেমন: Winter 2026"></label>
    <label class="f"><span>বড় শিরোনাম</span><input name="big" value="<?= e($e['big']) ?>" placeholder="যেমন: NEW ARRIVALS"></label>
    <label class="f"><span>নিচের লাইন</span><input name="sub" value="<?= e($e['sub']) ?>"></label>
    <div class="g3"><label class="f"><span>বাটনের লেখা</span><input name="btn" value="<?= e($e['btn']) ?>"></label><label class="f" style="grid-column:span 2"><span>ক্লিক করলে কোথায় যাবে</span><input name="link" value="<?= e($e['link']) ?>" list="links"><small>নিচের তালিকা থেকে বাছতে পারেন</small></label></div>
    <datalist id="links"><option value="shop">সব প্রোডাক্ট</option><option value="shop?sale=1">সেল</option><option value="shop?sort=new">নতুন</option><?php foreach ($tree as $d): ?><option value="shop?dept=<?= e($d['slug']) ?>"><?= e($d['name']) ?></option><?php foreach ($d['kids'] as $k): ?><option value="shop?cat=<?= e($k['slug']) ?>"><?= e($k['name']) ?></option><?php endforeach; endforeach; ?></datalist>
    <label class="f"><span>সাজানোর নম্বর</span><input type="number" name="sort" value="<?= (int)$e['sort'] ?>"></label>
    <label class="sw"><input type="checkbox" name="active" value="1"<?= $e['active'] ? ' checked' : '' ?>><i></i><span>চালু</span></label>
    <div class="row"><button class="b b-dark">সেভ করুন</button></div>
  </form>
  <?php if ($e['id']): ?><form method="post" class="card row" onsubmit="return confirm('মুছে ফেলবেন?')"><?= $csrf ?><input type="hidden" name="do" value="slide_del"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><button class="b b-red">এই ব্যানার মুছুন</button></form><?php endif; ?>
</div>
<?php
    break;

case 'texts':
    echo $form('<h2>দোকানের পরিচয়</h2><div class="g2i">' . $fi('shop_name', 'দোকানের নাম') . $fi('shop_tag', 'নামের নিচের ছোট লেখা') . '</div>'
        . '<div class="g2i"><div class="f"><span>লোগো (না দিলে নামটা লেখা হিসেবে দেখাবে)</span>' . (S('logo') ? '<img src="' . e(img(S('logo'))) . '" class="cprev logo">' . '<label class="mini"><input type="checkbox" name="rm_logo" value="1"> লোগো সরান</label>' : '') . '<label class="up"><input type="file" name="logo" accept="image/*"><span>লোগো আপলোড</span></label></div>'
        . '<div class="f"><span>ফেভিকন (ব্রাউজার ট্যাবের ছোট আইকন)</span>' . (S('favicon') ? '<img src="' . e(img(S('favicon'))) . '" class="cprev fav"><label class="mini"><input type="checkbox" name="rm_favicon" value="1"> সরান</label>' : '') . '<label class="up"><input type="file" name="favicon" accept="image/*"><span>আইকন আপলোড</span></label></div></div>'
        . '<h2>যোগাযোগ</h2><div class="g2i">' . $fi('phone', 'মোবাইল নম্বর') . $fi('whatsapp', 'হোয়াটসঅ্যাপ নম্বর', 'খালি রাখলে উপরের নম্বরই হবে') . $fi('email', 'ইমেইল') . $fi('trade_license', 'ট্রেড লাইসেন্স নম্বর (ঐচ্ছিক)') . '</div>' . $ft('address', 'ঠিকানা', '', 2)
        . '<h2>সোশ্যাল মিডিয়া লিংক</h2><div class="g2i">' . $fi('facebook', 'Facebook পেজ লিংক') . $fi('instagram', 'Instagram লিংক') . $fi('tiktok', 'TikTok লিংক') . $fi('youtube', 'YouTube লিংক') . '</div>'
        . '<h2>সাইটের লেখা</h2>' . $ft('footer_about', 'ফুটারের ছোট পরিচিতি', '', 3) . '<div class="g2i">' . $fi('new_arrivals_title', '"New Arrivals" শিরোনাম') . $fi('view_all_text', '"View All" বাটনের লেখা') . $fi('add_cart_text', '"Add to cart" বাটনের লেখা') . $fi('buy_now_text', '"Buy now" বাটনের লেখা') . '</div>'
        . '<h2>পেজের লেখা</h2>' . $ft('about', 'About us পেজ', '', 5) . $ft('refund', 'Refund and Returns Policy', '', 5) . $ft('privacy', 'Privacy Policy', '', 4) . $ft('terms', 'Terms & Conditions', '', 4));
    break;

case 'offers':
    echo $form('<h2>হোমপেজের অফার ব্যাজ</h2><p class="mut">স্লাইডারের নিচে ৪টা ছোট বক্সে দেখায় (যেমন ফ্রি ডেলিভারি, ক্যাশ অন ডেলিভারি)। কোনোটা খালি রাখলে সেটা দেখাবে না।</p>' . $fc('strip_on', 'অফার ব্যাজগুলো দেখাবে') . '<div class="g2i">' . $fi('strip1', 'ব্যাজ ১ (ট্রাক আইকন)') . $fi('strip2', 'ব্যাজ ২ (টাকা আইকন)') . $fi('strip3', 'ব্যাজ ৩ (ফেরত আইকন)') . $fi('strip4', 'ব্যাজ ৪ (শিল্ড আইকন)') . '</div>'
        . '<p class="mut">প্রতিটা প্রোডাক্টে আলাদা ব্যাজ (New, Best Seller), ফ্রি ডেলিভারি আর % ছাড় দিতে প্রোডাক্ট এডিট পেজে যান। আগের দাম দিলে % ছাড় নিজে নিজে দেখায়।</p>'
        . '<h2>ডেলিভারি চার্জ</h2><div class="g3">' . $fi('delivery_inside', 'ঢাকার ভিতরে ৳', '', 'number') . $fi('delivery_outside', 'ঢাকার বাইরে ৳', '', 'number') . $fi('free_over', 'এত টাকার বেশি কিনলে ফ্রি ডেলিভারি ৳', '০ দিলে বন্ধ', 'number') . '</div>'
        . '<h2>ভাসমান বাটন</h2>' . $fc('float_call', 'কল বাটন দেখাবে') . $fc('float_wa', 'হোয়াটসঅ্যাপ বাটন দেখাবে'));
    break;

case 'payment':
    echo $form('<h2>পেমেন্টের উপায়</h2>' . $fc('cod_on', 'ক্যাশ অন ডেলিভারি চালু')
        . '<div class="pm">' . $fc('bkash_on', 'bKash চালু') . $fi('bkash_number', 'bKash নম্বর (Send Money)') . '</div>'
        . '<div class="pm">' . $fc('nagad_on', 'Nagad চালু') . $fi('nagad_number', 'Nagad নম্বর') . '</div>'
        . '<div class="pm">' . $fc('rocket_on', 'Rocket চালু') . $fi('rocket_number', 'Rocket নম্বর') . '</div>'
        . '<p class="mut">কাস্টমার টাকা পাঠিয়ে চেকআউটে Transaction ID লিখবে, আপনি অর্ডারে সেটা দেখে মিলিয়ে নেবেন।</p>'
        . '<h2>ফুটারের পেমেন্ট লোগো</h2>' . $fc('show_cards', 'VISA, Mastercard, AMEX, bKash, Nagad, Rocket, Upay লোগো ফুটারে দেখাবে'));
    break;

case 'tracking':
    echo $form('<h2>Facebook Pixel ও Conversions API</h2><p class="mut">Pixel দিলে সাইটে PageView, ViewContent, AddToCart, InitiateCheckout, Purchase নিজে নিজে যায়। Access Token দিলে Purchase আর ViewContent সার্ভার থেকেও (CAPI) যায়, ফলে বিজ্ঞাপনের হিসাব আরো ঠিক হয়।</p>'
        . $fi('pixel_id', 'Pixel ID', 'Events Manager → Data sources → আপনার Pixel → Settings এ নম্বরটা পাবেন')
        . $ft('capi_token', 'Conversions API Access Token', 'Events Manager → Settings → Conversions API → Generate access token', 3)
        . $fi('capi_test', 'Test event code (শুধু টেস্টের সময়)', 'টেস্ট শেষে খালি করে দিন')
        . '<h2>ডোমেইন ভেরিফিকেশন</h2>' . $fi('fb_domain_verify', 'Facebook domain verification কোড', 'Business settings → Brand safety → Domains → Meta-tag থেকে content="..." এর ভিতরের লেখাটা শুধু দিন')
        . $fi('google_verify', 'Google Search Console কোড', 'HTML tag পদ্ধতির content="..." এর লেখাটা') . $fi('ga4_id', 'Google Analytics 4 ID', 'যেমন G-XXXXXXX')
        . '<h2>SEO</h2>' . $fi('home_title', 'হোমপেজের টাইটেল (Google এ দেখায়)') . $ft('meta_desc', 'সাইটের বিবরণ (Google এ নিচে দেখায়)', '', 3)
        . '<h2>অর্ডার নোটিফিকেশন</h2>' . $fi('order_email', 'নতুন অর্ডার এলে এই ইমেইলে খবর যাবে', '', 'email')
        . '<details><summary>অ্যাডভান্সড: &lt;head&gt; এ বাড়তি কোড</summary>' . $ft('head_code', 'কোড (না বুঝলে খালি রাখুন)', '', 4) . '</details>');
    break;

case 'subs':
    $rows = db()->query("SELECT * FROM subscribers ORDER BY id DESC")->fetchAll();
    ?>
<div class="card"><div class="ch"><h2>সাবস্ক্রাইবার (<?= bn_num(count($rows)) ?>)</h2><a class="b b-line b-sm" href="<?= $A('p=subs_csv') ?>">CSV ডাউনলোড</a></div>
<?php if (!$rows): ?><p class="mut">এখনো কেউ সাবস্ক্রাইব করেনি।</p><?php else: ?><div class="tw"><table><thead><tr><th>ইমেইল / মোবাইল</th><th>তারিখ</th><th></th></tr></thead><tbody><?php foreach ($rows as $r): ?><tr><td><?= e($r['contact']) ?></td><td><?= date('d M Y', (int)$r['created']) ?></td><td><form method="post"><?= $csrf ?><input type="hidden" name="do" value="sub_del"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="b b-line b-sm">মুছুন</button></form></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
<?php
    break;

case 'security':
    ?>
<div class="g2">
  <form class="card" method="post"><?= $csrf ?><input type="hidden" name="do" value="pass">
    <h2>পাসওয়ার্ড বদলান</h2>
    <label class="f"><span>এখনকার পাসওয়ার্ড</span><input type="password" name="cur" required autocomplete="current-password"></label>
    <label class="f"><span>নতুন পাসওয়ার্ড</span><input type="password" name="n1" required minlength="6" autocomplete="new-password"></label>
    <label class="f"><span>নতুন পাসওয়ার্ড আবার</span><input type="password" name="n2" required minlength="6" autocomplete="new-password"></label>
    <button class="b b-dark">পাসওয়ার্ড বদলান</button>
  </form>
  <div class="card"><h2>ব্যাকআপ</h2><p class="mut">সব প্রোডাক্ট, অর্ডার, সেটিংস আর আপলোড করা ছবি একটা zip ফাইলে ডাউনলোড হবে। মাঝে মাঝে নিয়ে রাখুন।</p><a class="b b-dark" href="<?= $A('p=backup') ?>">সব ডাটা ডাউনলোড করুন</a></div>
</div>
<?php
    break;

default:
    echo '<div class="card">পেজ পাওয়া যায়নি।</div>';
}
?>
  </div>
  <footer class="afoot"><p class="credit"><small class="cr-l">Designed &amp; developed by</small><span class="cr-g"><a class="cr" href="https://www.linkedin.com/in/abid-islam-a926ab2b5/" target="_blank" rel="noopener"><i class="cr-in">in</i>Abid Islam</a> <a class="cr" href="https://boostnixmedia.com/" target="_blank" rel="noopener"><i class="cr-b">B</i>Boostnix Media</a></span></p></footer>
</div>
<script>
document.querySelectorAll('[data-fill]').forEach(function(box){var inp=document.querySelector('[name="'+box.dataset.fill+'"]');box.addEventListener('click',function(e){var b=e.target.closest('button');if(b&&inp){inp.value=b.dataset.v;inp.focus();}});});
document.querySelectorAll('[data-preview]').forEach(function(inp){inp.addEventListener('change',function(){var box=document.querySelector('[data-previews]');box.innerHTML='';Array.from(inp.files).forEach(function(f){var u=URL.createObjectURL(f);var d=document.createElement('div');d.className='im';d.innerHTML='<img src="'+u+'" alt=""><span class="im-a">নতুন</span>';box.appendChild(d);});});});
document.querySelectorAll('form').forEach(function(f){f.addEventListener('submit',function(){var b=f.querySelector('button.b-dark');if(b&&!f.dataset.sent){f.dataset.sent=1;setTimeout(function(){b.disabled=true;b.textContent='সেভ হচ্ছে...';},10);}});});
</script>
</body></html>
