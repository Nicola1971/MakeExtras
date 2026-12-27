<?php
/**
 * MakeExtras - English
 */
$_mex['close']                = 'Close';
$_mex['no_permission']        = 'You do not have permission to use MakeExtras.';
$_mex['tab_create']           = 'Create archive';
$_mex['tab_archives']         = 'Archives';
$_mex['tab_help']             = 'Help';
$_mex['archive_name']         = 'Archive name';
$_mex['archive_name_help']    = 'Letters, numbers, dot, dash and underscore. The .zip extension is added automatically.';
$_mex['add_date']             = 'Add date and time to the archive name';
$_mex['use_defaults']         = 'Properties: use the default values';
$_mex['use_defaults_help']    = 'For extras to distribute: the properties of snippets, plugins and modules get their default values instead of the values set on this site.';
$_mex['no_tv_templates']      = 'TVs: do not assign to templates';
$_mex['no_tv_templates_help'] = 'The TVs are installed with no template assignments: you assign them on the destination site.';
$_mex['archives_folder']      = 'Archives folder';
$_mex['folder_protected']     = 'Protected from direct access';
$_mex['folder_not_protected'] = 'The archives folder contains other files, so MakeExtras did not protect it from direct access (.htaccess). Use an empty folder dedicated to the archives.';
$_mex['folder_invalid']       = 'The archives folder cannot be the site root or a folder above it';
$_mex['folder_create_error']  = 'Unable to create the archives folder';
$_mex['folder_not_writable']  = 'The archives folder is not writable';
$_mex['select_all']           = 'Select all';
$_mex['select_by_type']       = 'By type';
$_mex['search']               = 'Filter elements...';
$_mex['expand_all']           = 'Expand all';
$_mex['collapse_all']         = 'Collapse all';
$_mex['selected']             = 'selected';
$_mex['uncategorized']        = 'Uncategorized';
$_mex['disabled']             = 'disabled';
$_mex['locked']               = 'locked';
$_mex['no_elements']          = 'No elements found.';
$_mex['create_archive']       = 'Create archive';
$_mex['processing']           = 'Creating the archive...';
$_mex['nothing_selected']     = 'Select at least one element.';
$_mex['nothing_to_export']    = 'None of the selected elements can be exported.';

$_mex['type_templates']       = 'Templates';
$_mex['type_tvs']             = 'Template Variables';
$_mex['type_chunks']          = 'Chunks';
$_mex['type_snippets']        = 'Snippets';
$_mex['type_plugins']         = 'Plugins';
$_mex['type_modules']         = 'Modules';

$_mex['file']                 = 'File';
$_mex['size']                 = 'Size';
$_mex['date']                 = 'Date';
$_mex['actions']              = 'Actions';
$_mex['download']             = 'Download';
$_mex['delete']               = 'Delete';
$_mex['confirm_delete']       = 'Delete this archive?';
$_mex['deleted']              = 'deleted';
$_mex['no_archives']          = 'No archives yet.';
$_mex['not_writable']         = 'is not writable';

$_mex['files_title']          = 'Files of assets/';
$_mex['files_help']           = 'The folders used by the selected elements are found in their code and checked automatically. Add or remove files and folders in the tree. The cache and the archives folder are never included.';
$_mex['files_selected']       = 'Files and folders in the archive';
$_mex['files_none']           = 'No files: the archive will contain only the elements.';
$_mex['files_detected']       = 'found in the code';
$_mex['files_detecting']      = 'Looking for the files used by the elements...';
$_mex['files_loading']        = 'Loading...';
$_mex['files_empty_dir']      = 'Empty folder';
$_mex['files_remove']         = 'Remove';
$_mex['files_error']          = 'Unable to read the folder: reload the page.';
$_mex['files_assets']         = 'Files of assets/';
$_mex['files_summary']        = '{files} files, {size}';
$_mex['files_too_many']       = 'Too many files: an archive can contain at most {max} files of assets/.';
$_mex['warn_file_skipped']    = 'File or folder "{path}" not added: it does not exist or it is not inside assets/.';

$_mex['archive_created']      = 'Archive created';
$_mex['archive_summary']      = '{files} tpl files, {size}';
$_mex['warnings']             = 'Check before using the archive';
$_mex['invalid_request']      = 'Invalid or expired request: reload the page and try again.';
$_mex['invalid_file']         = 'Invalid file';
$_mex['zip_missing']          = 'The PHP ZipArchive extension is not available.';
$_mex['zip_error']            = 'Unable to create the archive';

$_mex['warn_tv_templates']    = 'TV "{name}" is assigned to templates not included in the archive ({templates}): on the destination site it will be assigned only to templates with the same name.';
$_mex['warn_tv_widget']       = 'TV "{name}": "{widget}" is not an output widget of Evolution, the value of the TV will be shown without formatting.';
$_mex['warn_tv_widget_params'] = 'TV "{name}": the parameters of the output widget contain text that Evolution does not use. It was left out of the archive, but it is still in the TV of this site: {text}';
$_mex['warn_tv_chunk']        = 'TV "{name}" uses chunks not included in the archive: {chunks}. Add them, or the TV will not find them on the destination site.';
$_mex['warn_multiline']       = '{type} "{name}": the field {field} contains line breaks that the installer cannot keep, they have been replaced with spaces.';
$_mex['warn_disabled_lost']   = '{type} "{name}" is disabled on this site: the installer does not keep this state, it will be installed enabled.';
$_mex['warn_empty_code']      = '{type} "{name}" skipped: the code is empty.';
$_mex['warn_snippet_php']     = 'Snippet "{name}": the code contains "<?php" and the installer would keep only the part after it. Check the snippet before using the archive.';
$_mex['warn_no_events']       = 'Plugin "{name}" has no events assigned.';

$_mex['help_html'] = '
<h3>How it works</h3>
<p>Select the elements to export: all of them, all the elements of a type, a whole category or single elements. Type a name for the archive and click <b>Create archive</b>. The archive is saved in the archives folder and listed in the <b>Archives</b> tab, where you can download or delete it.</p>
<h3>What the archive contains</h3>
<p>The .zip contains a folder with the name of the archive and, inside it, a .tpl file for each element in the folders of the Evolution CMS installer:</p>
<ul>
<li><code>archive-name/install/assets/templates/</code>, <code>tvs/</code>, <code>chunks/</code>, <code>snippets/</code>, <code>plugins/</code>, <code>modules/</code></li>
</ul>
<p>The main folder follows the structure of the zip files downloaded from GitHub, required by the Extras module.</p>
<p>Each .tpl keeps the category, the properties, the plugin events and disabled state, the TV settings and their template assignments. The properties are written in the classic format (<code>&amp;key=Label;type;value</code>) with the values set on the site, or with the default values when <b>Properties: use the default values</b> is checked. With <b>TVs: do not assign to templates</b> the TVs are exported with no template assignments.</p>
<h3>Using the archive</h3>
<ul>
<li><b>Extras / MyExtras</b>: install the .zip as it is (upload or link). To add the files of the extra, put them in the main folder in the same structure as the site (for example <code>archive-name/assets/snippets/myextra/</code>).</li>
<li><b>Installer</b>: copy the content of the main folder in the root of a site (so that <code>install/assets</code> ends up inside the <code>install</code> folder of Evolution) and run the installer: the elements are listed in the installation options.</li>
</ul>
<h3>Files in assets</h3>
<p>The section <b>Files of assets/</b> under the elements adds files and folders of <code>assets/</code> to the archive, in the same structure as the site (<code>archive-name/assets/...</code>).</p>
<ul>
<li><b>Found in the code:</b> when you select the elements, MakeExtras looks in their code for paths like <code>assets/snippets/name/</code> or <code>assets/templates/name/</code> and checks them. Shared folders (<code>assets/lib</code>, <code>js</code>, <code>images</code>, <code>files</code>, <code>media</code>...) are never proposed: add them from the tree if they are needed. A path built in the code (for example <code>\'assets/modules/\' . $name</code>) cannot be found.</li>
<li><b>Tree:</b> check a folder to add all its content, or a single file. Uncheck an item in the list to leave it out, even if it was found in the code.</li>
<li>The cache, the archives folder and the folders <code>.git</code>, <code>.svn</code> and <code>node_modules</code> are never included. At most ' . MakeExtrasAssets::MAX_FILES . ' files.</li>
</ul>
<h3>Limits of the installer</h3>
<ul>
<li>Elements with the same name as existing ones update them on the destination site. A plugin with a different description is installed as a new plugin and the existing one is disabled.</li>
<li>TVs are assigned to templates by name (unless <b>TVs: do not assign to templates</b> is checked).</li>
<li>Only plugins keep the disabled state.</li>
<li>Elements without a category are installed without a category.</li>
</ul>
<p>The module settings (Configuration tab of the module): <code>&amp;archive_dir</code> archives folder, relative to the site root or absolute path.</p>
';
