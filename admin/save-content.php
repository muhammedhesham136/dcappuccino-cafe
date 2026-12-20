<?php
// Saves the "Website" tab (texts, photo choices, contact links) into ../content.json
require dirname(__FILE__) . '/_common.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, array('error' => 'POST only'));
same_origin();

$raw = file_get_contents('php://input');
if ($raw === false || strlen($raw) > 400000) out(413, array('error' => 'content is too large'));
$in = json_decode($raw, true);
if (!is_array($in)) out(400, array('error' => 'invalid JSON'));
$bad = array('error' => 'content is invalid or too large');

$text = array('en' => array(), 'ar' => array());
$count = 0;
foreach (array('en', 'ar') as $l) {
    if (!isset($in['text'][$l])) continue;
    if (!is_array($in['text'][$l])) out(400, $bad);
    foreach ($in['text'][$l] as $k => $v) {
        if (++$count > 400) out(400, $bad);
        if (!is_string($k) || !preg_match('/^[A-Za-z0-9_]{1,24}$/', $k) || $k === 'cats') out(400, $bad);
        if (!s($v, 700)) out(400, $bad);
        $text[$l][$k] = trim($v);
    }
}

$images = array();
if (isset($in['images'])) {
    if (!is_array($in['images'])) out(400, $bad);
    foreach ($in['images'] as $slot => $path) {
        if (!is_string($slot) || !preg_match('/^[a-z0-9_]{1,20}$/', $slot)) out(400, $bad);
        if (!s($path, 160) || !preg_match('/^images\/(uploads\/)?[\w.\-]+$/', $path)) out(400, $bad);
        $images[$slot] = $path;
    }
}

$links = array();
if (isset($in['links'])) {
    if (!is_array($in['links'])) out(400, $bad);
    $L = $in['links'];
    if (!empty($L['phone'])) {
        $v = preg_replace('/[\s\-()]/', '', (string)$L['phone']);
        if (!preg_match('/^\+?[0-9]{6,16}$/', $v)) out(400, array('error' => 'phone number is not valid'));
        $links['phone'] = $v;
    }
    if (!empty($L['whatsapp'])) {
        $v = preg_replace('/[\s\-()+]/', '', (string)$L['whatsapp']);
        if (!preg_match('/^[0-9]{6,16}$/', $v)) out(400, array('error' => 'WhatsApp number is not valid'));
        $links['whatsapp'] = $v;
    }
    foreach (array('facebook', 'instagram', 'maps') as $k) {
        if (empty($L[$k])) continue;
        $v = trim((string)$L[$k]);
        if (!s($v, 300) || !preg_match('#^https://[^\s<>"\']+$#', $v)) out(400, array('error' => $k . ' link must start with https://'));
        $links[$k] = $v;
    }
}

write_json('content', array(
    'version' => 1,
    'text' => array('en' => (object)$text['en'], 'ar' => (object)$text['ar']),
    'images' => (object)$images,
    'links' => (object)$links,
));
out(200, array('ok' => true, 'savedAt' => date('c')));
