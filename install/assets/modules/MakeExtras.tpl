/**
 * MakeExtras
 *
 * Create installable archives (.zip) of templates, TVs, chunks, snippets, plugins and modules for the Evolution CMS installer and Extras
 *
 * @category    module
 * @version     1.0.0
 * @author      Nicola Lambathakis
 * @license     http://www.gnu.org/copyleft/gpl.html GNU Public License (GPL)
 * @icon        fa fa-file-archive-o
 * @internal    @shareparams 0
 * @internal    @installset base
 * @internal    @modx_category Admin
 * @internal    @properties &archive_dir=Archives folder (relative to site root or absolute path);string;_makeextras_archives/
 * @documentation Requirements: Evolution CMS 1.4 or later, PHP 7.4 or later, ZipArchive. Based on MakeInstall by Keith Penton and Nicola Lambathakis
 * @reportissues https://github.com/Nicola1971/MakeExtras/issues
 * @lastupdate  15/12/2026
 */
return require MODX_BASE_PATH . 'assets/modules/makeextras/makeextras.module.php';
