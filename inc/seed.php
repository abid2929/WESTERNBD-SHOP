<?php
// First-run demo data. Runs once when the database is empty.
function seed_all(PDO $p): void {
    $d = json_decode((string)file_get_contents(__DIR__ . '/seed-data.json'), true);
    $p->beginTransaction();
    foreach (defaults() as $k => $v) $p->prepare("INSERT OR IGNORE INTO settings(k,v) VALUES(?,?)")->execute([$k, $v]);
    // Initial admin password: from data/first-password.txt if present (deleted after use)
    $pf = ROOT . '/data/first-password.txt';
    if (is_file($pf)) {
        $pw = trim((string)file_get_contents($pf));
        if ($pw !== '') $p->prepare("UPDATE settings SET v=? WHERE k='admin_pass'")->execute([password_hash($pw, PASSWORD_DEFAULT)]);
        @unlink($pf);
    }
    $ids = [];
    $ci = $p->prepare("INSERT INTO categories(parent_id,slug,name,name_bn,image,cover,sort,in_menu,on_home,active) VALUES(?,?,?,?,?,?,?,1,?,1)");
    foreach ($d['cats'] as $c) {
        $pid = $c['parent'] !== '' ? ($ids[$c['parent']] ?? 0) : 0;
        $ci->execute([$pid, $c['slug'], $c['name'], $c['bn'], $c['img'], $c['cover'] ?? '', $c['sort'], 1]);
        $ids[$c['slug']] = (int)$p->lastInsertId();
    }
    $pi = $p->prepare("INSERT INTO products(slug,name,cat_id,price,mrp,images,sizes,colors,description,badge,free_delivery,stock,new_arrival,sort,active,created) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?)");
    $used = [];
    $t = time();
    foreach ($d['products'] as $i => $r) {
        $slug = slugify($r['name']); $b = $slug; $n = 2; while (isset($used[$slug])) $slug = $b . '-' . $n++; $used[$slug] = 1;
        $badge = ''; $free = 0;
        if ($r['price'] >= 4000) { $free = 1; }
        if ($i % 7 === 0) $badge = 'New';
        if ($i % 11 === 3) $badge = 'Best Seller';
        $desc = trim(($r['short'] !== '' && !str_contains($r['desc'], $r['short']) ? $r['short'] . "\n\n" : '') . $r['desc']);
        $pi->execute([$slug, $r['name'], $ids[$r['cat']] ?? 0, (int)$r['price'], (int)$r['mrp'], json_encode($r['imgs'] ?? [$r['img']]), $r['sizes'], $r['colors'], $desc, $badge, $free, 30 + ($i * 7) % 40, $i % 4 === 0 ? 1 : 0, $i, $t - $i * 3600]);
    }
    $si = $p->prepare("INSERT INTO slides(type,image,small,big,sub,btn,link,sort,active) VALUES(?,?,?,?,?,?,?,?,1)");
    foreach ($d['slides'] as $i => $s) $si->execute([$s['type'], $s['image'], $s['small'], $s['big'], $s['sub'], $s['btn'], $s['link'], $i]);
    $p->commit();
}
