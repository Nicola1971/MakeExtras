<?php
/**
 * MakeExtras - helper functions
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}

function mex_h($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function mex_cfg($modx, $key, $default = '')
{
    if (method_exists($modx, 'getConfig')) {
        $v = $modx->getConfig($key);
        if ($v !== null && $v !== false) {
            return $v;
        }
    }
    return isset($modx->config[$key]) ? $modx->config[$key] : $default;
}

/**
 * Language strings: english as base, the manager language over it.
 */
function mex_load_lang($dir, $language)
{
    $_mex = array();
    include $dir . 'english.php';
    $language = preg_replace('/[^a-z_-]/i', '', (string)$language);
    // Evo 3.x uses codes ("it"), Evo 1.4 names ("italian")
    $codes = array('en' => 'english', 'it' => 'italian', 'de' => 'german', 'es' => 'spanish', 'fr' => 'francais', 'nl' => 'nederlands', 'ru' => 'russian', 'uk' => 'ukrainian');
    $code = strtolower(substr($language, 0, 2));
    if ((strlen($language) === 2 || preg_match('/^[a-z]{2}[_-]/i', $language)) && isset($codes[$code])) {
        $language = $codes[$code];
    }
    if ($language !== '' && $language !== 'english' && is_file($dir . $language . '.php')) {
        include $dir . $language . '.php';
    }
    return $_mex;
}

/**
 * Replaces {key} placeholders.
 */
function mex_ph($str, array $ph)
{
    foreach ($ph as $k => $v) {
        $str = str_replace('{' . $k . '}', (string)$v, $str);
    }
    return $str;
}

/**
 * Folder from the module configuration: relative to the site root or absolute.
 */
function mex_resolve_dir($dir, $base, $default)
{
    $dir = trim(str_replace('\\', '/', (string)$dir));
    if ($dir === '') {
        $dir = $default;
    }
    if (!preg_match('#^(/|[A-Za-z]:/)#', $dir)) {
        $dir = $base . ltrim($dir, '/');
    }
    return rtrim($dir, '/') . '/';
}

/**
 * Creates the archives folder and protects it (.htaccess + index.html).
 * The protection is added only to a folder used by MakeExtras alone, so a
 * shared folder (e.g. assets/images/) is never closed by mistake.
 *
 * @return array error (string), protected (bool)
 */
function mex_prepare_dir($dir, $base, array $lang)
{
    $res = array('error' => '', 'protected' => false);
    $realBase = realpath($base);
    $created = false;
    if (!is_dir($dir)) {
        // a folder that does not exist yet cannot be the root or above it
        if (!@mkdir($dir, 0755, true)) {
            $res['error'] = $lang['folder_create_error'] . ': <b>' . mex_h($dir) . '</b>';
            return $res;
        }
        $created = true;
    }
    $real = realpath($dir);
    if ($real === false || ($realBase !== false && strpos(rtrim(str_replace('\\', '/', $realBase), '/') . '/', rtrim(str_replace('\\', '/', $real), '/') . '/') === 0)) {
        $res['error'] = $lang['folder_invalid'] . ': <b>' . mex_h($dir) . '</b>';
        return $res;
    }
    if (!is_writable($dir)) {
        $res['error'] = $lang['folder_not_writable'] . ': <b>' . mex_h($dir) . '</b>';
        return $res;
    }
    if ($created || mex_dir_is_ours($dir)) {
        if (!is_file($dir . '.htaccess')) {
            @file_put_contents($dir . '.htaccess', "# MakeExtras: no direct access\n"
                . "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n"
                . "<IfModule !mod_authz_core.c>\n    Order deny,allow\n    Deny from all\n</IfModule>\n");
        }
        if (!is_file($dir . 'index.html')) {
            @file_put_contents($dir . 'index.html', '');
        }
    }
    $res['protected'] = is_file($dir . '.htaccess');
    return $res;
}

/**
 * True when the folder holds only MakeExtras files: archives, protection
 * files and the folders written by MakeExtras 1.x.
 */
function mex_dir_is_ours($dir)
{
    $allowedDirs = array('chunks', 'modules', 'plugins', 'snippets', 'templates', 'tvs');
    foreach (scandir($dir) as $f) {
        if ($f === '.' || $f === '..' || $f === '.htaccess' || $f === 'index.html') {
            continue;
        }
        if (is_dir($dir . $f)) {
            if (!in_array($f, $allowedDirs, true)) {
                return false;
            }
        } elseif (!preg_match('/\.zip(\.part)?$/i', $f)) {
            return false;
        }
    }
    return true;
}

/**
 * Archive name typed by the user: letters, numbers, dot, dash, underscore.
 */
function mex_archive_name($name)
{
    $name = preg_replace('/\.zip$/i', '', trim((string)$name));
    $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', $name);
    $name = trim(preg_replace('/-{2,}/', '-', $name), '-._');
    return substr($name, 0, 80);
}

/**
 * An archive of the folder, or false.
 */
function mex_safe_file($dir, $name)
{
    $name = (string)$name;
    if ($name !== basename($name) || !preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]*\.zip$/', $name)) {
        return false;
    }
    return is_file($dir . $name) ? $name : false;
}

function mex_unique_name($dir, $name)
{
    if (!file_exists($dir . $name)) {
        return $name;
    }
    $stem = substr($name, 0, -4);
    $i = 2;
    while (file_exists($dir . $stem . '-' . $i . '.zip')) {
        $i++;
    }
    return $stem . '-' . $i . '.zip';
}

/**
 * Archives of the folder, newest first.
 */
function mex_archives($dir)
{
    $list = array();
    if (!is_dir($dir)) {
        return $list;
    }
    foreach (scandir($dir) as $f) {
        if (mex_safe_file($dir, $f) !== false) {
            $list[] = array('name' => $f, 'size' => filesize($dir . $f), 'time' => filemtime($dir . $f));
        }
    }
    usort($list, function ($a, $b) {
        return $b['time'] - $a['time'];
    });
    return $list;
}

/**
 * Selection sent by the page: "chunks:1,2|snippets:5".
 */
function mex_parse_selection($str, array $types)
{
    $sel = array();
    foreach (explode('|', (string)$str) as $part) {
        $part = explode(':', $part, 2);
        if (count($part) !== 2 || !in_array($part[0], $types, true)) {
            continue;
        }
        foreach (explode(',', $part[1]) as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $sel[$part[0]][$id] = $id;
            }
        }
    }
    foreach ($sel as $type => $ids) {
        $sel[$type] = array_values($ids);
    }
    return $sel;
}

function mex_size($bytes)
{
    $bytes = (float)$bytes;
    if ($bytes >= 1048576) {
        return round($bytes / 1048576, 2) . ' MB';
    }
    if ($bytes >= 1024) {
        return round($bytes / 1024, 1) . ' KB';
    }
    return (int)$bytes . ' B';
}

function mex_end_buffers()
{
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
}

function mex_redirect($url)
{
    mex_end_buffers();
    header('Location: ' . $url);
    exit;
}

function mex_json(array $data)
{
    mex_end_buffers();
    header('Content-Type: application/json; charset=UTF-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($data);
    exit;
}

function mex_send_file($path, $name)
{
    mex_end_buffers();
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    readfile($path);
    exit;
}

/**
 * Message box: array(type, html) with type alert|warning|success.
 */
function mex_message(array $m, $close = 'Close')
{
    $classes = array('success' => 'mex-ok', 'warning' => 'mex-warn');
    $class = isset($classes[$m[0]]) ? $classes[$m[0]] : 'mex-error';
    return '<div class="mex-msg ' . $class . '"><button type="button" class="mex-close" title="' . mex_h($close) . '" aria-label="' . mex_h($close) . '">&times;</button>' . $m[1] . '</div>';
}

/**
 * Full page of the module.
 */
function mex_page($modx, array $lang, $body, array $messages, $moduleId = 0, $version = '')
{
    $theme = preg_replace('/[^A-Za-z0-9_-]/', '', (string)mex_cfg($modx, 'manager_theme', 'default'));
    $charset = (string)mex_cfg($modx, 'modx_charset', 'UTF-8');
    $assets = (defined('MODX_SITE_URL') ? MODX_SITE_URL : '../') . 'assets/modules/makeextras/';
    // the date of the files in the URL: an updated module is never served from the browser cache
    $dir = dirname(__DIR__) . '/';
    $cssV = mex_h($version . '-' . @filemtime($dir . 'css/style.css'));
    $jsV = mex_h($version . '-' . @filemtime($dir . 'js/makeextras.js'));
    // dark / light mode of the manager
    $modes = array('', 'lightness', 'light', 'dark', 'darkness');
    // cookie of the mode chosen in the manager: EVO_themeMode on Evo 3.x, MODX_themeMode on 1.4
    $mode = 0;
    foreach (array('EVO_themeMode', 'MODX_themeMode') as $cookie) {
        if (isset($_COOKIE[$cookie]) && (int)$_COOKIE[$cookie] > 0 && (int)$_COOKIE[$cookie] < count($modes)) {
            $mode = (int)$_COOKIE[$cookie];
            break;
        }
    }
    if (!$mode) {
        $mode = (int)mex_cfg($modx, 'manager_theme_mode', 3);
    }
    $bodyClass = !empty($modes[$mode]) ? $modes[$mode] : '';

    $jsLang = array(
        'processing'       => $lang['processing'],
        'nothing_selected' => $lang['nothing_selected'],
        'files_none'       => $lang['files_none'],
        'files_detected'   => $lang['files_detected'],
        'files_detecting'  => $lang['files_detecting'],
        'files_loading'    => $lang['files_loading'],
        'files_empty_dir'  => $lang['files_empty_dir'],
        'files_remove'     => $lang['files_remove'],
        'files_error'      => $lang['files_error'],
    );

    // colors and styles of the manager theme, as in the other pages
    $evt = $modx->invokeEvent('OnManagerMainFrameHeaderHTMLBlock');
    $head = is_array($evt) ? implode("\n", $evt) : '';

    $out = '<!DOCTYPE html>
<html class="' . mex_h($bodyClass) . '">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=' . mex_h($charset) . '" />
    <title>MakeExtras</title>
    <link rel="stylesheet" type="text/css" href="media/style/' . $theme . '/style.css" />
    <link rel="stylesheet" type="text/css" href="' . $assets . 'css/style.css?v=' . $cssV . '" />
    <script src="' . $assets . 'js/jquery.min.js"></script>
    <script src="' . $assets . 'js/stupidtable.min.js"></script>
    <script>var mexLang = ' . json_encode($jsLang) . ';</script>
    <script src="' . $assets . 'js/makeextras.js?v=' . $jsV . '"></script>
    ' . $head . '
</head>
<body class="' . mex_h(trim('mex ' . $bodyClass)) . '">
<h1 class="mex-title"><i class="fa fa-file-archive-o" aria-hidden="true"></i> MakeExtras' . ($version !== '' ? ' <span class="mex-ver">' . mex_h($version) . '</span>' : '') . '</h1>
<div class="mex-main">
<div class="message" aria-live="polite">';
    foreach ($messages as $m) {
        $out .= mex_message($m, $lang['close']);
    }
    $out .= '</div>' . $body . '
</div>
</body>
</html>';
    return $out;
}

