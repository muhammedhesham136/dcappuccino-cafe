<?php
// GET  upload.php          -> { images: [ "images/x.jpg", ... ] }  every photo the site can use
// POST upload.php (file)   -> { ok, path }                          saves a new photo in images/uploads/
require dirname(__FILE__) . '/_common.php';

function list_images() {
    $root = site_root();
    $found = array();
    foreach (array('images', 'images/uploads') as $dir) {
        $d = $root . '/' . $dir;
        if (!is_dir($d)) continue;
        foreach (scandir($d) as $f) {
            if (preg_match('/^[\w.\-]+\.(jpe?g|png|webp)$/i', $f) && is_file($d . '/' . $f)) $found[] = $dir . '/' . $f;
        }
    }
    return $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET') out(200, array('images' => list_images()));
if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(405, array('error' => 'GET or POST only'));
same_origin();

if (!isset($_FILES['file']) || !is_array($_FILES['file'])) out(400, array('error' => 'no file received'));
$f = $_FILES['file'];
if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) out(413, array('error' => 'the photo is too big (max 6 MB)'));
if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) out(400, array('error' => 'upload failed, please try again'));
if ($f['size'] > 6 * 1024 * 1024) out(413, array('error' => 'the photo is too big (max 6 MB)'));

$info = @getimagesize($f['tmp_name']);
$types = array(IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png');
if (defined('IMAGETYPE_WEBP')) $types[IMAGETYPE_WEBP] = 'webp';
if (!$info || !isset($types[$info[2]])) out(400, array('error' => 'only JPG, PNG or WebP photos are allowed'));
$ext = $types[$info[2]];

$dir = site_root() . '/images/uploads';
if (!is_dir($dir) && !@mkdir($dir, 0755, true)) out(500, array('error' => 'cannot create images/uploads on the server'));

$base = strtolower(preg_replace('/[^a-z0-9]+/i', '-', pathinfo($f['name'], PATHINFO_FILENAME)));
$base = trim(substr($base, 0, 30), '-');
if ($base === '') $base = 'photo';
$name = $base . '-' . substr(md5(uniqid('', true)), 0, 6) . '.' . $ext;
$dest = $dir . '/' . $name;

// Re-save through GD when available: shrinks huge phone photos (max 2000px wide) and strips anything hidden in the file.
$saved = false;
$create = array('jpg' => 'imagecreatefromjpeg', 'png' => 'imagecreatefrompng', 'webp' => 'imagecreatefromwebp');
$save = array('jpg' => 'imagejpeg', 'png' => 'imagepng', 'webp' => 'imagewebp');
if (function_exists($create[$ext]) && function_exists($save[$ext]) && $info[0] * $info[1] < 40000000) {
    $im = @$create[$ext]($f['tmp_name']);
    if ($im) {
        $w = imagesx($im); $h = imagesy($im);
        if ($w > 2000) {
            $nh = (int)round($h * 2000 / $w);
            $n = imagecreatetruecolor(2000, $nh);
            if ($ext !== 'jpg') { imagealphablending($n, false); imagesavealpha($n, true); }
            imagecopyresampled($n, $im, 0, 0, 0, 0, 2000, $nh, $w, $h);
            imagedestroy($im); $im = $n;
        } elseif ($ext !== 'jpg') { imagealphablending($im, false); imagesavealpha($im, true); }
        $saved = $ext === 'png' ? @imagepng($im, $dest, 6) : @$save[$ext]($im, $dest, 85);
        imagedestroy($im);
    }
}
if (!$saved && !@move_uploaded_file($f['tmp_name'], $dest)) out(500, array('error' => 'could not save the photo on the server'));
@chmod($dest, 0644);
out(200, array('ok' => true, 'path' => 'images/uploads/' . $name));
