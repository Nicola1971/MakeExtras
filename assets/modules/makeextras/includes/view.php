<?php
/**
 * MakeExtras - page
 *
 * @var array  $mexLang
 * @var string $mexUrl
 * @var string $mexToken
 * @var array  $mexCats
 * @var array  $mexElements
 * @var array  $mexArchives
 * @var string $mexExportDir
 * @var string $mexBase
 * @var array  $mexDir
 * @var string $mexLastName
 * @var bool   $mexDefaults
 * @var bool   $mexNoTvTpl
 */
if (!defined('IN_MANAGER_MODE') || IN_MANAGER_MODE !== true) {
    die('<b>INCLUDE_ORDERING_ERROR</b><br /><br />Please use the EVO Content Manager instead of accessing this file directly.');
}

$mexIcons = array(
    'templates' => 'fa-newspaper-o',
    'tvs'       => 'fa-list-alt',
    'chunks'    => 'fa-th-large',
    'snippets'  => 'fa-code',
    'plugins'   => 'fa-plug',
    'modules'   => 'fa-cubes',
);

// elements by category, then by type
$mexByCat = array();
$mexTypeCount = array();
$mexTotal = 0;
foreach ($mexElements as $type => $list) {
    $mexTypeCount[$type] = count($list);
    $mexTotal += count($list);
    foreach ($list as $el) {
        $cat = isset($mexCats[$el['category']]) ? $el['category'] : 0;
        $mexByCat[$cat][$type][] = $el;
    }
}
$mexCatOrder = array();
foreach ($mexCats as $id => $name) {
    if (isset($mexByCat[$id])) {
        $mexCatOrder[$id] = $name;
    }
}
natcasesort($mexCatOrder);
if (isset($mexByCat[0])) {
    $mexCatOrder[0] = $mexLang['uncategorized'];
}

$mexShowDir = (strpos($mexExportDir, $mexBase) === 0) ? substr($mexExportDir, strlen($mexBase)) : $mexExportDir;
?>
<div class="sectionBody">
<form id="mexForm" method="post" action="<?= mex_h($mexUrl) ?>">
    <input type="hidden" name="opcode" value="" />
    <input type="hidden" name="filename" value="" />
    <input type="hidden" name="mex_sel" value="" />
    <input type="hidden" name="mex_files" value="" />
    <input type="hidden" name="mex_token" value="<?= mex_h($mexToken) ?>" />

<div class="tab-pane" id="makeExtrasPane">

    <!-- ============================================================ create -->
    <div class="tab-page" id="tabCreate">
        <h2 class="tab"><i class="fa fa-file-archive-o"></i> <?= mex_h($mexLang['tab_create']) ?></h2>
        <div class="container container-body">

            <div class="mex-archive row form-row">
                <div class="col-md-6">
                    <label for="mexName"><b><?= mex_h($mexLang['archive_name']) ?></b></label>
                    <div class="mex-name">
                        <input type="text" class="form-control" id="mexName" name="mex_name" maxlength="80" value="<?= mex_h($mexLastName) ?>" placeholder="extra-name" />
                        <span class="mex-ext">.zip</span>
                        <?php if ($mexTotal) { ?>
                        <a href="#" id="mexCreate" class="btn btn-success btn-load" data-opcode="create"><i class="fa fa-file-archive-o"></i> <?= mex_h($mexLang['create_archive']) ?></a>
                        <?php } ?>
                    </div>
                    <small class="info"><?= mex_h($mexLang['archive_name_help']) ?></small>
                </div>
                <div class="col-md-6">
                    <label class="mex-check-label"><input type="checkbox" name="mex_date" value="1" /> <?= mex_h($mexLang['add_date']) ?></label>
                    <label class="mex-check-label mex-check-next"><input type="checkbox" name="mex_defaults" value="1"<?= $mexDefaults ? ' checked' : '' ?> /> <?= mex_h($mexLang['use_defaults']) ?></label>
                    <small class="info"><?= mex_h($mexLang['use_defaults_help']) ?></small>
                    <label class="mex-check-label mex-check-next"><input type="checkbox" name="mex_no_tv_tpl" value="1"<?= $mexNoTvTpl ? ' checked' : '' ?> /> <?= mex_h($mexLang['no_tv_templates']) ?></label>
                    <small class="info"><?= mex_h($mexLang['no_tv_templates_help']) ?></small>
                    <p class="info"><?= mex_h($mexLang['archives_folder']) ?>: <b><?= mex_h($mexShowDir) ?></b>
                        <?php if ($mexDir['protected']) { ?> <i class="fa fa-lock" title="<?= mex_h($mexLang['folder_protected']) ?>"></i><?php } ?></p>
                </div>
            </div>

            <?php if (!$mexTotal) { ?>
                <p class="info"><?= mex_h($mexLang['no_elements']) ?></p>
            <?php } else { ?>

            <div class="mex-toolbar">
                <label class="mex-all"><input type="checkbox" id="mexCheckAll" /> <b><?= mex_h($mexLang['select_all']) ?></b> (<?= (int)$mexTotal ?>)</label>
                <span class="mex-types">
                    <span class="info"><?= mex_h($mexLang['select_by_type']) ?>:</span>
                    <?php foreach ($mexTypeCount as $type => $n) {
                        if (!$n) {
                            continue;
                        } ?>
                        <label><input type="checkbox" class="mex-type-check" value="<?= mex_h($type) ?>" /> <i class="fa <?= $mexIcons[$type] ?>"></i> <?= mex_h($mexLang['type_' . $type]) ?> <span class="info">(<?= (int)$n ?>)</span></label>
                    <?php } ?>
                </span>
            </div>
            <div class="mex-toolbar">
                <input type="text" class="form-control mex-search" id="mexSearch" placeholder="<?= mex_h($mexLang['search']) ?>" />
                <a href="#" id="mexExpandAll"><i class="fa fa-plus-square-o"></i> <?= mex_h($mexLang['expand_all']) ?></a>
                <a href="#" id="mexCollapseAll"><i class="fa fa-minus-square-o"></i> <?= mex_h($mexLang['collapse_all']) ?></a>
                <span class="mex-selected"><b id="mexSelCount">0</b> <?= mex_h($mexLang['selected']) ?></span>
            </div>

            <div class="mex-cats">
                <?php foreach ($mexCatOrder as $catId => $catName) {
                    $catTotal = 0;
                    foreach ($mexByCat[$catId] as $list) {
                        $catTotal += count($list);
                    } ?>
                <div class="mex-cat mex-collapsed" data-cat="<?= (int)$catId ?>">
                    <div class="mex-cat-head">
                        <i class="fa fa-angle-right fa-fw mex-cat-arrow"></i>
                        <input type="checkbox" class="mex-cat-check" />
                        <span class="mex-cat-name"><i class="fa fa-folder-o"></i> <b><?= mex_h($catName) ?></b></span>
                        <span class="mex-cat-count info">0/<?= (int)$catTotal ?></span>
                    </div>
                    <div class="mex-cat-body">
                        <?php foreach (MakeExtrasExporter::TYPES as $type) {
                            if (empty($mexByCat[$catId][$type])) {
                                continue;
                            } ?>
                        <div class="mex-type">
                            <div class="mex-type-title"><i class="fa <?= $mexIcons[$type] ?>"></i> <?= mex_h($mexLang['type_' . $type]) ?></div>
                            <ul>
                                <?php foreach ($mexByCat[$catId][$type] as $el) {
                                    $search = function_exists('mb_strtolower') ? mb_strtolower($el['name'] . ' ' . $el['caption'] . ' ' . strip_tags($el['description']), 'UTF-8') : strtolower($el['name'] . ' ' . $el['caption'] . ' ' . strip_tags($el['description'])); ?>
                                <li class="mex-el" data-search="<?= mex_h($search) ?>">
                                    <label><input type="checkbox" class="mex-el-check" data-type="<?= mex_h($type) ?>" value="<?= (int)$el['id'] ?>" />
                                        <?= mex_h($el['name']) ?></label>
                                    <?php if ($el['disabled']) { ?><span class="mex-badge"><?= mex_h($mexLang['disabled']) ?></span><?php } ?>
                                    <?php if ($el['locked']) { ?><i class="fa fa-lock info" title="<?= mex_h($mexLang['locked']) ?>"></i><?php } ?>
                                    <?php $desc = trim(strip_tags($el['description']));
                                    if ($desc !== '') { ?><small class="info"><?= mex_h($desc) ?></small><?php } ?>
                                </li>
                                <?php } ?>
                            </ul>
                        </div>
                        <?php } ?>
                    </div>
                </div>
                <?php } ?>
            </div>

            <div class="mex-files" id="mexFiles" data-url="<?= mex_h($mexUrl) ?>">
                <div class="mex-files-title"><i class="fa fa-folder-open-o"></i> <b><?= mex_h($mexLang['files_title']) ?></b></div>
                <small class="info"><?= mex_h($mexLang['files_help']) ?></small>
                <div class="mex-files-cols">
                    <div class="mex-files-col">
                        <ul class="mex-tree" id="mexTree">
                            <li class="mex-node mex-dir" data-path="assets">
                                <div class="mex-node-row"><i class="fa fa-angle-right fa-fw mex-node-arrow"></i><i class="fa fa-folder-o"></i> <span class="mex-node-name">assets</span></div>
                            </li>
                        </ul>
                    </div>
                    <div class="mex-files-col">
                        <div class="mex-type-title"><?= mex_h($mexLang['files_selected']) ?> <span class="mex-files-status info" id="mexFilesStatus"></span></div>
                        <ul class="mex-files-list" id="mexFilesList"></ul>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>

    <!-- ============================================================ archives -->
    <div class="tab-page" id="tabArchives">
        <h2 class="tab"><i class="fa fa-archive"></i> <?= mex_h($mexLang['tab_archives']) ?> (<?= count($mexArchives) ?>)</h2>
        <div class="container container-body">
            <?php if (!count($mexArchives)) { ?>
                <p class="info"><?= mex_h($mexLang['no_archives']) ?></p>
            <?php } else { ?>
            <div class="table-responsive">
            <table class="table data makeextras" id="mexArchives">
                <thead>
                <tr>
                    <th data-sort="string-ins"><?= mex_h($mexLang['file']) ?> <i class="fa fa-sort mex-sort"></i></th>
                    <th data-sort="int"><?= mex_h($mexLang['size']) ?> <i class="fa fa-sort mex-sort"></i></th>
                    <th data-sort="int" data-sort-default="desc" class="mex-sorted"><?= mex_h($mexLang['date']) ?> <i class="fa fa-sort-desc mex-sort"></i></th>
                    <th class="text-right"><?= mex_h($mexLang['actions']) ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($mexArchives as $p) { ?>
                <tr>
                    <td><i class="fa fa-file-archive-o"></i> <?= mex_h($p['name']) ?></td>
                    <td data-sort-value="<?= (int)$p['size'] ?>"><?= mex_h(mex_size($p['size'])) ?></td>
                    <td data-sort-value="<?= (int)$p['time'] ?>"><?= mex_h(date('Y-m-d H:i', $p['time'])) ?></td>
                    <td class="actions text-right text-nowrap">
                        <a class="btn btn-sm mex-action" href="<?= mex_h($mexUrl . '&mex_dl=' . rawurlencode($p['name'])) ?>" title="<?= mex_h($mexLang['download']) ?>"><i class="fa fa-download"></i></a>
                        <a class="btn btn-sm mex-action mex-action-delete" href="#" data-opcode="delete" data-file="<?= mex_h($p['name']) ?>" data-confirm="<?= mex_h($mexLang['confirm_delete'] . ' ' . $p['name']) ?>" title="<?= mex_h($mexLang['delete']) ?>"><i class="fa fa-trash"></i></a>
                    </td>
                </tr>
                <?php } ?>
                </tbody>
            </table>
            </div>
            <?php } ?>
        </div>
    </div>

    <!-- ============================================================ help -->
    <div class="tab-page" id="tabHelp">
        <h2 class="tab"><i class="fa fa-question-circle"></i> <?= mex_h($mexLang['tab_help']) ?></h2>
        <div class="container container-body mex-help">
            <?= $mexLang['help_html'] ?>
        </div>
    </div>

</div>
</form>
</div>
