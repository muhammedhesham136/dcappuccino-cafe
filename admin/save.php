<?php
// Saves the menu edited in /admin/ into ../menu.json (plain PHP, no database).
// Works on ordinary shared hosting (PHP 5.4+). The previous menu is kept as ../menu.backup.json.
// Protect the /admin folder with a directory password in cPanel (see HOSTING.md):
// this file lives inside it, so only people who pass that password can save.

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

function out($code, $data) { http_response_code($code); echo json_encode($data); exit; }
function s($v, $max) {
    if (!is_string($v)) return false;
    $len = function_exists('mb_strlen') ? mb_strlen($v, 'UTF-8') : strlen($v);
    return $len <= $max;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, array('error' => 'POST only'));

// Refuse writes that come from another website.
if (!empty($_SERVER['HTTP_ORIGIN'])) {
    $oh = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    $hh = preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
    if (strcasecmp((string)$oh, $hh) !== 0) out(403, array('error' => 'bad origin'));
}

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 600000) out(413, array('error' => 'menu data is too large'));
$in = json_decode($raw, true);
if (!is_array($in) || !isset($in['categories']) || !is_array($in['categories'])) out(400, array('error' => 'invalid JSON'));

$cats = $in['categories'];
if (count($cats) < 1 || count($cats) > 30) out(400, array('error' => 'menu data is invalid or too large'));

$bad = array('error' => 'menu data is invalid or too large');
$total = 0; $keys = array(); $categories = array();
foreach ($cats as $c) {
    if (!is_array($c) || !isset($c['key'], $c['name'], $c['img'], $c['items'])) out(400, $bad);
    if (!s($c['key'], 40) || !preg_match('/^[a-z0-9_-]+$/i', $c['key']) || isset($keys[$c['key']])) out(400, $bad);
    $keys[$c['key']] = true;
    $n = $c['name'];
    if (!is_array($n) || !isset($n['en'], $n['ar']) || !s($n['en'], 80) || !s($n['ar'], 80) || trim($n['en']) === '' || trim($n['ar']) === '') out(400, $bad);
    if (!s($c['img'], 120) || !preg_match("/^images\/(uploads\/)?[\w.\-]+$/", $c["img"])) out(400, $bad);
    if (!is_array($c['items']) || count($c['items']) > 60) out(400, $bad);
    $items = array();
    foreach ($c['items'] as $i) {
        $total++;
        if (!is_array($i) || !isset($i['id'], $i['en'], $i['ar']) || !is_array($i['en']) || !is_array($i['ar'])) out(400, $bad);
        $ed = isset($i['en']['desc']) ? $i['en']['desc'] : '';
        $ad = isset($i['ar']['desc']) ? $i['ar']['desc'] : '';
        if (!s($i['id'], 40) || !isset($i['en']['name'], $i['ar']['name'])) out(400, $bad);
        if (!s($i['en']['name'], 120) || !s($i['ar']['name'], 120) || !s($ed, 400) || !s($ad, 400)) out(400, $bad);
        $price = null;
        if (isset($i['price']) && $i['price'] !== '' && $i['price'] !== null) {
            if (!is_numeric($i['price'])) out(400, $bad);
            $price = $i['price'] + 0;
            if ($price < 0 || $price > 100000) out(400, $bad);
        }
        $row = array(
            'id' => $i['id'],
            'en' => array('name' => trim($i['en']['name']), 'desc' => trim($ed)),
            'ar' => array('name' => trim($i['ar']['name']), 'desc' => trim($ad)),
            'price' => $price,
            'fav' => !empty($i['fav']),
            'hidden' => !empty($i['hidden']),
        );
        // optional photo of the item
        if (isset($i['img']) && $i['img'] !== '' && $i['img'] !== null) {
            if (!s($i['img'], 120) || !preg_match("/^images\/(uploads\/)?[\w.\-]+$/", $i['img'])) out(400, $bad);
            $row['img'] = $i['img'];
        }
        $items[] = $row;
    }
    $categories[] = array('key' => $c['key'], 'name' => array('en' => trim($n['en']), 'ar' => trim($n['ar'])), 'img' => $c['img'], 'items' => $items);
}
if ($total > 300) out(400, $bad);

$images = array();
if (isset($in['images']) && is_array($in['images'])) {
    foreach ($in['images'] as $p) {
        if (s($p, 120) && preg_match('/^images\/(uploads\/)?[\w.\-]+$/', $p)) $images[$p] = true;
    }
}
$images = array_slice(array_keys($images), 0, 100);
$cur = isset($in['currency']) && is_array($in['currency']) ? $in['currency'] : array();
$menu = array(
    'version' => 1,
    'images' => $images,
    'currency' => array(
        'en' => (isset($cur['en']) && s($cur['en'], 12) && $cur['en'] !== '') ? $cur['en'] : 'EGP',
        'ar' => (isset($cur['ar']) && s($cur['ar'], 12) && $cur['ar'] !== '') ? $cur['ar'] : 'جنيه',
    ),
    'categories' => $categories,
);

$flags = 0;
if (defined('JSON_UNESCAPED_UNICODE')) $flags |= JSON_UNESCAPED_UNICODE;
if (defined('JSON_PRETTY_PRINT')) $flags |= JSON_PRETTY_PRINT;
$json = json_encode($menu, $flags);
if ($json === false) out(500, array('error' => 'could not encode the menu'));

$root = dirname(dirname(__FILE__));
$file = $root . '/menu.json';
if (is_file($file)) @copy($file, $root . '/menu.backup.json');

$ok = false;
$tmp = $file . '.tmp';
if (@file_put_contents($tmp, $json . "\n", LOCK_EX) !== false) {
    $ok = @rename($tmp, $file);
    if (!$ok) @unlink($tmp);
}
if (!$ok) $ok = (@file_put_contents($file, $json . "\n", LOCK_EX) !== false);
if (!$ok) out(500, array('error' => 'menu.json is not writable: set the file permission to 644 (or 664) and try again'));

out(200, array('ok' => true, 'savedAt' => date('c')));
