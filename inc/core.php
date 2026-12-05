<?php
// Core: database, settings, helpers. PHP 8 + SQLite, no external libraries.
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
define('VERSION', '1.0.0');
date_default_timezone_set('Asia/Dhaka');
mb_internal_encoding('UTF-8');

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!is_dir(ROOT . '/data')) @mkdir(ROOT . '/data', 0755, true);
    $pdo = new PDO('sqlite:' . ROOT . '/data/shop.db');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA journal_mode=WAL; PRAGMA foreign_keys=ON;');
    migrate($pdo);
    return $pdo;
}

function migrate(PDO $p): void {
    $p->exec("CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT)");
    $p->exec("CREATE TABLE IF NOT EXISTS categories (id INTEGER PRIMARY KEY, parent_id INTEGER DEFAULT 0, slug TEXT UNIQUE, name TEXT, name_bn TEXT, title TEXT, image TEXT, sort INTEGER DEFAULT 0, in_menu INTEGER DEFAULT 1, on_home INTEGER DEFAULT 1, active INTEGER DEFAULT 1)");
    $p->exec("CREATE TABLE IF NOT EXISTS products (id INTEGER PRIMARY KEY, slug TEXT UNIQUE, name TEXT, cat_id INTEGER, price INTEGER, mrp INTEGER DEFAULT 0, images TEXT, sizes TEXT, colors TEXT, description TEXT, badge TEXT, free_delivery INTEGER DEFAULT 0, stock INTEGER DEFAULT 50, new_arrival INTEGER DEFAULT 0, sort INTEGER DEFAULT 0, active INTEGER DEFAULT 1, created INTEGER)");
    $p->exec("CREATE TABLE IF NOT EXISTS slides (id INTEGER PRIMARY KEY, type TEXT, image TEXT, small TEXT, big TEXT, sub TEXT, btn TEXT, link TEXT, sort INTEGER DEFAULT 0, active INTEGER DEFAULT 1)");
    $p->exec("CREATE TABLE IF NOT EXISTS orders (id INTEGER PRIMARY KEY, code TEXT, name TEXT, phone TEXT, address TEXT, area TEXT, note TEXT, items TEXT, subtotal INTEGER, delivery INTEGER, total INTEGER, payment TEXT, trx TEXT, status TEXT DEFAULT 'new', seen INTEGER DEFAULT 0, ip TEXT, created INTEGER)");
    $oc = array_column($p->query("PRAGMA table_info(orders)")->fetchAll(), 'name');
    $cc = array_column($p->query("PRAGMA table_info(categories)")->fetchAll(), 'name');
    if (!in_array('cover', $cc, true)) $p->exec("ALTER TABLE categories ADD COLUMN cover TEXT DEFAULT ''");
    if (!in_array('paid', $oc, true)) $p->exec("ALTER TABLE orders ADD COLUMN paid TEXT DEFAULT 'due'");
    $p->exec("UPDATE settings SET v='' WHERE k='shop_tag' AND v='ওয়েস্টার্নবিডি'");
    $p->exec("CREATE TABLE IF NOT EXISTS attempts (ip TEXT, t INTEGER)");
    $p->exec("CREATE TABLE IF NOT EXISTS subscribers (id INTEGER PRIMARY KEY, contact TEXT UNIQUE, created INTEGER)");
    $n = (int)$p->query("SELECT COUNT(*) FROM settings")->fetchColumn();
    if ($n === 0) { require_once ROOT . '/inc/seed.php'; seed_all($p); }
}

function defaults(): array {
    return [
        'shop_name' => 'WESTERNBD', 'shop_tag' => '', 'logo' => '', 'favicon' => '',
        'phone' => '01617-806065', 'whatsapp' => '01617806065', 'email' => 'info@westernbd.com',
        'address' => 'Kha-3/Kha, Jagannathpur, Vatara, Dhaka-1229', 'trade_license' => 'TRAD/DNCC/033633/2024',
        'footer_about' => 'WesternBD offers stylish clothing with high quality materials and a clean modern look. Cash on delivery all over Bangladesh.',
        'facebook' => '', 'instagram' => '', 'tiktok' => '', 'youtube' => '',
        'home_title' => 'Premium Clothing Online Shop in Bangladesh',
        'meta_desc' => 'Shop premium hoodies, sweatshirts, t-shirts, panjabi, jeans, joggers and jerseys. Cash on delivery all over Bangladesh.',
        'new_arrivals_title' => 'NEW ARRIVALS', 'view_all_text' => 'View All', 'add_cart_text' => 'ADD TO CART', 'buy_now_text' => 'BUY NOW',
        'strip_on' => '1',
        'strip1' => 'Free delivery on orders over ৳2000', 'strip2' => 'Cash on delivery all over Bangladesh',
        'strip3' => '7 days easy exchange', 'strip4' => '100% premium quality fabric',
        'delivery_inside' => '70', 'delivery_outside' => '130', 'free_over' => '2000',
        'cod_on' => '1', 'bkash_on' => '0', 'bkash_number' => '', 'nagad_on' => '0', 'nagad_number' => '', 'rocket_on' => '0', 'rocket_number' => '',
        'show_cards' => '1',
        'pixel_id' => '', 'capi_token' => '', 'capi_test' => '', 'fb_domain_verify' => '', 'google_verify' => '', 'ga4_id' => '', 'head_code' => '',
        'order_email' => '', 'float_call' => '1', 'float_wa' => '1',
        'privacy' => "We only collect the information needed to deliver your order (name, phone, address). We never sell or share it with anyone else.",
        'refund' => "If you receive a wrong or damaged product, tell us within 3 days and we will exchange it. Size exchange is available within 7 days if the product is unused and the tag is intact. Delivery charge for size exchange is paid by the customer.",
        'terms' => "Prices and stock can change without notice. An order is confirmed after our team calls you. Please check the product in front of the delivery person before paying.",
        'about' => "We make premium everyday clothing for Bangladesh: hoodies, sweatshirts, t-shirts, panjabi, jeans, joggers, jerseys and more. Every piece is checked by hand before it leaves our store.",
        'admin_pass' => '',
    ];
}

function S(string $k): string {
    static $cache = null;
    if ($cache === null || $k === '__reset') {
        $cache = defaults();
        foreach (db()->query("SELECT k, v FROM settings") as $r) $cache[$r['k']] = (string)$r['v'];
        if ($k === '__reset') return '';
    }
    return $cache[$k] ?? '';
}
function S_set(string $k, string $v): void {
    db()->prepare("INSERT INTO settings(k,v) VALUES(?,?) ON CONFLICT(k) DO UPDATE SET v=excluded.v")->execute([$k, $v]);
}

function bnc(?string $s): string { return preg_match('/[\x{0980}-\x{09FF}]/u', (string)$s) ? ' bn' : ''; }
function e(?string $s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function base(): string {
    static $b = null;
    if ($b === null) {
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        if (str_ends_with($dir, '/admin')) $dir = substr($dir, 0, -6);
        $b = rtrim($dir, '/') . '/';
    }
    return $b;
}
function url(string $p = ''): string { return base() . ltrim($p, '/'); }
function asset(string $p): string {
    $f = ROOT . '/' . ltrim($p, '/');
    return url($p) . (is_file($f) ? '?v=' . filemtime($f) : '');
}
function full_url(string $p = ''): string {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    return ($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . url($p);
}
function tk(int|float $n): string { return '৳' . number_format((float)$n); }
function slugify(string $s): string {
    $s = strtolower(trim(preg_replace('~[^A-Za-z0-9]+~', '-', $s), '-'));
    return $s !== '' ? $s : 'item-' . substr(md5(uniqid('', true)), 0, 6);
}
function uniq_slug(string $table, string $s, int $id = 0): string {
    $base = slugify($s); $slug = $base; $i = 2;
    while (true) {
        $st = db()->prepare("SELECT id FROM $table WHERE slug=? AND id<>?"); $st->execute([$slug, $id]);
        if (!$st->fetch()) return $slug;
        $slug = $base . '-' . $i++;
    }
}
// Smaller copy of an image if one exists (photo.webp -> photo-s.webp)
function img_s(?string $p): string {
    $p = (string)$p;
    if ($p === '') return url('assets/img/placeholder.svg');
    if (preg_match('~^https?://~', $p)) return $p;
    $s = preg_replace('~\.(webp|jpg|jpeg|png)$~i', '-s.$1', $p);
    return url(is_file(ROOT . '/' . $s) ? $s : $p);
}
function img(?string $p): string {
    $p = (string)$p;
    if ($p === '') return url('assets/img/placeholder.svg');
    return preg_match('~^https?://~', $p) ? $p : url($p);
}
function pimages(array $p): array { $a = json_decode((string)$p['images'], true); return is_array($a) ? array_values(array_filter($a)) : []; }
function discount(array $p): int { return ($p['mrp'] > $p['price'] && $p['mrp'] > 0) ? (int)round(($p['mrp'] - $p['price']) * 100 / $p['mrp']) : 0; }

function categories(bool $all = false): array {
    return db()->query("SELECT * FROM categories " . ($all ? '' : 'WHERE active=1 ') . "ORDER BY sort, id")->fetchAll();
}
function cat_by_id(int $id): ?array { $s = db()->prepare("SELECT * FROM categories WHERE id=?"); $s->execute([$id]); return $s->fetch() ?: null; }
function products_where(string $where = '1', array $args = [], string $order = 'p.sort, p.id DESC', int $limit = 0, int $offset = 0): array {
    $sql = "SELECT p.*, c.name AS cat_name, c.slug AS cat_slug FROM products p LEFT JOIN categories c ON c.id=p.cat_id WHERE p.active=1 AND (c.active=1 OR c.id IS NULL) AND ($where) ORDER BY $order" . ($limit ? " LIMIT $limit OFFSET $offset" : '');
    $s = db()->prepare($sql); $s->execute($args); return $s->fetchAll();
}

function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 64); }
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16)); return $_SESSION['csrf']; }
function csrf_ok(): bool { return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']); }
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('nwsid');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'path' => base()]);
    @session_start();
}

// Save an uploaded image as webp (max 1400px) plus a small -s copy (500px). Returns relative path or ''.
function save_upload(array $f, string $prefix = 'img'): string {
    if (($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) return '';
    if ($f['size'] > 15 * 1024 * 1024) return '';
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) return '';
    $dir = 'uploads/' . date('Y-m');
    if (!is_dir(ROOT . '/' . $dir)) @mkdir(ROOT . '/' . $dir, 0755, true);
    $name = $prefix . '-' . date('His') . '-' . bin2hex(random_bytes(4));
    if (!function_exists('imagecreatefromstring') || !function_exists('imagewebp')) {
        $ext = image_type_to_extension($info[2], false);
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        move_uploaded_file($f['tmp_name'], ROOT . "/$dir/$name.$ext");
        return "$dir/$name.$ext";
    }
    $src = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
    if (!$src) return '';
    if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $ex = @exif_read_data($f['tmp_name']); $o = (int)($ex['Orientation'] ?? 1);
        if ($o === 3) $src = imagerotate($src, 180, 0); elseif ($o === 6) $src = imagerotate($src, -90, 0); elseif ($o === 8) $src = imagerotate($src, 90, 0);
    }
    $out = function ($im, int $max, string $path, int $q) {
        $w = imagesx($im); $h = imagesy($im); $r = min(1, $max / max($w, $h));
        $nw = (int)round($w * $r); $nh = (int)round($h * $r);
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false); imagesavealpha($dst, true);
        imagecopyresampled($dst, $im, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagewebp($dst, $path, $q); imagedestroy($dst);
    };
    $out($src, 1600, ROOT . "/$dir/$name.webp", 84);
    $out($src, 560, ROOT . "/$dir/$name-s.webp", 80);
    imagedestroy($src);
    return "$dir/$name.webp";
}

// Facebook Conversions API (server side). Silent on failure.
function capi_send(string $event, array $custom, array $user = [], string $eventId = '', string $sourceUrl = ''): void {
    $pid = trim(S('pixel_id')); $tok = trim(S('capi_token'));
    if ($pid === '' || $tok === '' || !function_exists('curl_init')) return;
    $ud = ['client_ip_address' => client_ip(), 'client_user_agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 400)];
    if (!empty($user['phone'])) { $ph = preg_replace('~\D~', '', $user['phone']); if (str_starts_with($ph, '01')) $ph = '88' . $ph; $ud['ph'] = [hash('sha256', $ph)]; }
    if (!empty($user['name'])) { $parts = preg_split('~\s+~', mb_strtolower(trim($user['name']))); $ud['fn'] = [hash('sha256', $parts[0])]; if (count($parts) > 1) $ud['ln'] = [hash('sha256', end($parts))]; }
    $ud['country'] = [hash('sha256', 'bd')];
    if (!empty($_COOKIE['_fbp'])) $ud['fbp'] = $_COOKIE['_fbp'];
    if (!empty($_COOKIE['_fbc'])) $ud['fbc'] = $_COOKIE['_fbc'];
    $data = ['data' => [[
        'event_name' => $event, 'event_time' => time(), 'action_source' => 'website',
        'event_source_url' => $sourceUrl ?: full_url(), 'event_id' => $eventId ?: bin2hex(random_bytes(8)),
        'user_data' => $ud, 'custom_data' => $custom,
    ]]];
    if (trim(S('capi_test')) !== '') $data['test_event_code'] = trim(S('capi_test'));
    $ch = curl_init('https://graph.facebook.com/v19.0/' . rawurlencode($pid) . '/events?access_token=' . rawurlencode($tok));
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($data), CURLOPT_HTTPHEADER => ['Content-Type: application/json'], CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 4]);
    @curl_exec($ch); curl_close($ch);
}

function paid_list(): array { return ['due' => 'বকেয়া', 'paid' => 'পরিশোধিত', 'partial' => 'আংশিক']; }
function status_list(): array {
    return ['new' => 'পেন্ডিং', 'confirmed' => 'কনফার্ম', 'shipped' => 'পাঠানো হয়েছে', 'delivered' => 'ডেলিভারি হয়েছে', 'cancelled' => 'বাতিল', 'returned' => 'ফেরত'];
}
