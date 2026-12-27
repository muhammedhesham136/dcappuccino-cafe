<?php
// Shared helpers for the admin endpoints (PHP 5.4+). Everything here lives inside /admin/,
// so the directory password you set in cPanel protects it (see HOSTING.md).
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

function out($code, $data) { http_response_code($code); echo json_encode($data); exit; }
function slen($v) { return function_exists('mb_strlen') ? mb_strlen($v, 'UTF-8') : strlen($v); }
function s($v, $max) { return is_string($v) && slen($v) <= $max; }

// Refuse writes that come from another website.
function same_origin() {
    if (empty($_SERVER['HTTP_ORIGIN'])) return;
    $oh = parse_url($_SERVER['HTTP_ORIGIN'], PHP_URL_HOST);
    $hh = preg_replace('/:\d+$/', '', isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '');
    if (strcasecmp((string)$oh, $hh) !== 0) out(403, array('error' => 'bad origin'));
}

function site_root() { return dirname(dirname(__FILE__)); }

// Write a JSON document next to the site, keeping the previous version as <name>.backup.json
function write_json($name, $data) {
    $flags = 0;
    if (defined('JSON_UNESCAPED_UNICODE')) $flags |= JSON_UNESCAPED_UNICODE;
    if (defined('JSON_PRETTY_PRINT')) $flags |= JSON_PRETTY_PRINT;
    if (defined('JSON_UNESCAPED_SLASHES')) $flags |= JSON_UNESCAPED_SLASHES;
    $json = json_encode($data, $flags);
    if ($json === false) out(500, array('error' => 'could not encode the data'));
    $file = site_root() . '/' . $name . '.json';
    if (is_file($file)) @copy($file, site_root() . '/' . $name . '.backup.json');
    $ok = false;
    $tmp = $file . '.tmp';
    if (@file_put_contents($tmp, $json . "\n", LOCK_EX) !== false) {
        $ok = @rename($tmp, $file);
        if (!$ok) @unlink($tmp);
    }
    if (!$ok) $ok = (@file_put_contents($file, $json . "\n", LOCK_EX) !== false);
    if (!$ok) out(500, array('error' => $name . '.json is not writable: set its file permission to 644 (or 664) and try again'));
}
