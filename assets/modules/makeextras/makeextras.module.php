<?php
/**
 * MakeExtras 1.0.0 for Evolution CMS 1.4.x (PHP 7.4 - 8.4)
 *
 * Creates installable archives (.zip) with the .tpl files of the selected
 * elements, in the structure of the Evolution installer (install/assets/...).
 *
 * Included by the module code (install/assets/modules/MakeExtras.tpl) inside
 * evalModule(): the module properties are local variables.
 *
 * Based on MakeInstall by Keith Penton and Nicola Lambathakis.
 *
 * @author  Nicola Lambathakis http://www.tattoocms.it/
 * @license GPL
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}
if (!isset($modx) || !is_object($modx)) {
    $modx = function_exists('evo') ? evo() : evolutionCMS();
}
$mexBasePath = defined('EVO_BASE_PATH') ? EVO_BASE_PATH : MODX_BASE_PATH;
$mexPath = $mexBasePath . 'assets/modules/makeextras/';
require_once $mexPath . 'includes/functions.php';
require_once $mexPath . 'classes/MakeExtrasExporter.php';

$mexVersion = '1.0.0';
$mexModuleId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$mexLang = mex_load_lang($mexPath . 'lang/', mex_cfg($modx, 'manager_language', 'english'));

// the archives contain the code of the site
if (!$modx->hasPermission('edit_snippet') || !$modx->hasPermission('edit_plugin')) {
    return mex_page($modx, $mexLang, '', array(array('alert', mex_h($mexLang['no_permission']))), $mexModuleId, $mexVersion);
}

// ------------------------------------------------------------------ settings
$mexBase = rtrim(str_replace('\\', '/', $mexBasePath), '/') . '/';
$mexExportDir = mex_resolve_dir(isset($archive_dir) ? (string)$archive_dir : '', $mexBase, '_makeextras_archives/');
$mexInstallset = (isset($installset) && trim((string)$installset) !== '') ? trim((string)$installset) : 'base';

$mexUrl = 'index.php?a=112&id=' . $mexModuleId;
// Evo 3.5.8+: every request to a=112 (GET too) must carry the manager CSRF token
$mexIsEvo3 = defined('EVO_CORE_PATH');
$mexCsrf = (function_exists('csrf_token') && $mexIsEvo3) ? (string)csrf_token() : '';
if ($mexCsrf !== '') {
    $mexUrl .= '&_token=' . rawurlencode($mexCsrf);
}

$mexMessages = array();
// messages saved before the redirect (POST -> redirect -> GET)
if (isset($_SESSION['makeextras_messages']) && is_array($_SESSION['makeextras_messages'])) {
    $mexMessages = $_SESSION['makeextras_messages'];
    unset($_SESSION['makeextras_messages']);
}
if (empty($_SESSION['makeextras_token'])) {
    $_SESSION['makeextras_token'] = bin2hex(random_bytes(16));
}
$mexToken = $_SESSION['makeextras_token'];

$mexDir = mex_prepare_dir($mexExportDir, $mexBase, $mexLang);
$mexExporter = new MakeExtrasExporter($modx, $mexInstallset);

// ------------------------------------------------------------------ download (GET)
if (isset($_GET['mex_dl']) && $mexDir['error'] === '') {
    $file = mex_safe_file($mexExportDir, (string)$_GET['mex_dl']);
    if ($file === false) {
        $mexMessages[] = array('alert', mex_h($mexLang['invalid_file']) . ': <b>' . mex_h((string)$_GET['mex_dl']) . '</b>');
    } else {
        mex_send_file($mexExportDir . $file, $file); // exit
    }
}

// ------------------------------------------------------------------ actions (POST)
$opcode = isset($_POST['opcode']) ? (string)$_POST['opcode'] : '';
if ($opcode !== '') {
    $result = array();
    if (!isset($_POST['mex_token']) || !is_string($_POST['mex_token']) || !hash_equals($mexToken, $_POST['mex_token'])) {
        $result[] = array('alert', mex_h($mexLang['invalid_request']));
    } elseif ($mexDir['error'] !== '') {
        $result[] = array('alert', $mexDir['error']);
    } else {
        switch ($opcode) {
            // ---------------------------------------------- create an archive
            case 'create':
                if (!class_exists('ZipArchive')) {
                    $result[] = array('alert', mex_h($mexLang['zip_missing']));
                    break;
                }
                $sel = mex_parse_selection(isset($_POST['mex_sel']) ? (string)$_POST['mex_sel'] : '', MakeExtrasExporter::TYPES);
                if (!count($sel)) {
                    $result[] = array('alert', mex_h($mexLang['nothing_selected']));
                    break;
                }
                $name = mex_archive_name(isset($_POST['mex_name']) ? (string)$_POST['mex_name'] : '');
                if ($name === '') {
                    $name = 'extra';
                }
                $_SESSION['makeextras_last_name'] = $name;
                $_SESSION['makeextras_defaults'] = !empty($_POST['mex_defaults']);
                $mexExporter->setUseDefaults(!empty($_POST['mex_defaults']));
                if (!empty($_POST['mex_date'])) {
                    $name .= '_' . date('Y-m-d-His');
                }
                $archive = mex_unique_name($mexExportDir, $name . '.zip');
                $tmp = $mexExportDir . $archive . '.part';
                try {
                    $pkg = $mexExporter->build($sel);
                    if (!count($pkg['files'])) {
                        throw new RuntimeException($mexLang['nothing_to_export']);
                    }
                    if (is_file($tmp)) {
                        unlink($tmp);
                    }
                    $zip = new ZipArchive();
                    if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                        throw new RuntimeException($mexLang['zip_error'] . ': ' . $archive);
                    }
                    // one root folder, like the GitHub archives: the Extras module
                    // installs the content of the first folder of the .zip
                    $root = substr($archive, 0, -4) . '/';
                    foreach ($pkg['files'] as $path => $content) {
                        $zip->addFromString($root . $path, $content);
                    }
                    if (!$zip->close() || !@rename($tmp, $mexExportDir . $archive)) {
                        throw new RuntimeException($mexLang['zip_error'] . ': ' . $archive);
                    }
                    $dl = $mexUrl . '&mex_dl=' . rawurlencode($archive);
                    $msg = '<h2><i class="fa fa-info-circle"></i> ' . mex_h($mexLang['archive_created']) . '</h2>'
                        . '<p><a class="btn btn-secondary textlink" href="' . mex_h($dl) . '"><i class="fa fa-download"></i> ' . mex_h($archive) . '</a> '
                        . mex_h(mex_ph($mexLang['archive_summary'], array('files' => count($pkg['files']), 'size' => mex_size(filesize($mexExportDir . $archive))))) . '</p><ul class="mex-summary">';
                    foreach (MakeExtrasExporter::TYPES as $type) {
                        if (!empty($pkg['summary'][$type])) {
                            $msg .= '<li><b>' . mex_h($mexLang['type_' . $type]) . ' (' . count($pkg['summary'][$type]) . '):</b> ' . mex_h(implode(', ', $pkg['summary'][$type])) . '</li>';
                        }
                    }
                    $msg .= '</ul>';
                    $result[] = array('success', $msg);
                    if (count($pkg['warnings'])) {
                        $w = '<b><i class="fa fa-exclamation-triangle"></i> ' . mex_h($mexLang['warnings']) . '</b><ul class="mex-summary">';
                        foreach ($pkg['warnings'] as $warning) {
                            $w .= '<li>' . mex_h(mex_ph($mexLang[$warning[0]], $warning[1])) . '</li>';
                        }
                        $result[] = array('warning', $w . '</ul>');
                    }
                    $modx->logEvent(0, 1, 'Archive created: ' . mex_h($archive) . ' (' . count($pkg['files']) . ' elements)', 'MakeExtras');
                } catch (Throwable $e) {
                    if (is_file($tmp)) {
                        @unlink($tmp);
                    }
                    $result[] = array('alert', mex_h($e->getMessage()));
                    $modx->logEvent(0, 3, mex_h($e->getMessage()), 'MakeExtras');
                }
                break;

            // ---------------------------------------------- delete an archive
            case 'delete':
                $filename = isset($_POST['filename']) ? (string)$_POST['filename'] : '';
                $file = mex_safe_file($mexExportDir, $filename);
                if ($file === false) {
                    $result[] = array('alert', mex_h($mexLang['invalid_file']) . ': <b>' . mex_h($filename) . '</b>');
                } elseif (@unlink($mexExportDir . $file)) {
                    $result[] = array('success', '<i class="fa fa-info-circle"></i> <b>' . mex_h($file) . '</b> ' . mex_h($mexLang['deleted']));
                    $modx->logEvent(0, 1, 'Archive deleted: ' . mex_h($file), 'MakeExtras');
                } else {
                    $result[] = array('alert', mex_h($mexLang['file']) . ' <b>' . mex_h($file) . '</b> ' . mex_h($mexLang['not_writable']));
                }
                break;
        }
    }
    // POST -> redirect -> GET: reloading the page does not repeat the action
    $_SESSION['makeextras_messages'] = $result;
    mex_redirect($mexUrl);
}

// ------------------------------------------------------------------ page
if ($mexDir['error'] !== '') {
    $mexMessages[] = array('alert', $mexDir['error']);
} elseif (!$mexDir['protected']) {
    $mexMessages[] = array('alert', '<i class="fa fa-exclamation-triangle"></i> ' . mex_h($mexLang['folder_not_protected']));
}
if (!class_exists('ZipArchive')) {
    $mexMessages[] = array('alert', mex_h($mexLang['zip_missing']));
}

$mexCats = $mexExporter->categories();
$mexElements = $mexExporter->listElements();
$mexArchives = mex_archives($mexExportDir);
$mexLastName = isset($_SESSION['makeextras_last_name']) ? (string)$_SESSION['makeextras_last_name'] : '';
$mexDefaults = !empty($_SESSION['makeextras_defaults']);

ob_start();
include $mexPath . 'includes/view.php';
$mexBody = ob_get_clean();

return mex_page($modx, $mexLang, $mexBody, $mexMessages, $mexModuleId, $mexVersion);
