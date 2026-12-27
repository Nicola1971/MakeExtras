/* MakeExtras */

// theme mode changed in the manager while the module is open: Evo 3.5 updates
// only some frames, so the page follows the value saved by the manager
// (localStorage, then cookie: EVO_themeMode on 3.x, MODX_themeMode on 1.4)
(function () {
    var modes = ['', 'lightness', 'light', 'dark', 'darkness'];
    var keys = ['EVO_themeMode', 'MODX_themeMode'];

    function cookie(name) {
        var m = document.cookie.match(new RegExp('(?:^|; )' + name + '=(\\d+)'));
        return m ? m[1] : null;
    }

    function saved() {
        var i, v;
        for (i = 0; i < keys.length; i++) {
            try {
                v = window.localStorage ? window.localStorage.getItem(keys[i]) : null;
            } catch (e) {
                v = null;
            }
            if (v === null) {
                v = cookie(keys[i]);
            }
            v = parseInt(v, 10);
            if (v > 0 && v < modes.length) {
                return modes[v];
            }
        }
        return '';
    }

    function apply() {
        var mode = saved();
        if (!mode || !document.body) {
            return;
        }
        [document.documentElement, document.body].forEach(function (el) {
            if (el.classList.contains(mode)) {
                return;
            }
            modes.forEach(function (m) {
                if (m) {
                    el.classList.remove(m);
                }
            });
            el.classList.add(mode);
        });
    }

    window.addEventListener('storage', function (e) {
        if (!e.key || keys.indexOf(e.key) > -1) {
            apply();
        }
    });
    window.addEventListener('focus', apply);
    document.addEventListener('visibilitychange', apply);
    // back on the page after the switch, if the browser sent no event
    var last = 0;
    document.addEventListener('mouseover', function () {
        var now = Date.now();
        if (now - last > 500) {
            last = now;
            apply();
        }
    }, {passive: true});
})();

jQuery(function ($) {
    var busy = false;
    var spinner = '<span class="spinner"><i class="fa fa-spinner fa-spin"></i></span> ';
    var lang = (typeof mexLang === 'object' && mexLang) ? mexLang : {};
    var form = document.getElementById('mexForm');

    function text(s) {
        return $('<span>').text(s || '').html();
    }

    // tabs: the open one is kept while the module is used
    function showTab(id) {
        if (!$('.mex-tab[data-tab="' + id + '"]').length) {
            return;
        }
        $('.mex-tab').each(function () {
            $(this).attr('aria-pressed', $(this).attr('data-tab') === id ? 'true' : 'false');
        });
        $('.mex-page').each(function () {
            this.hidden = this.id !== id;
        });
        try {
            window.sessionStorage.setItem('makeextras_tab', id);
        } catch (e) {}
    }
    $('.mex-tab').on('click', function () {
        showTab($(this).attr('data-tab'));
    });
    try {
        showTab(window.sessionStorage.getItem('makeextras_tab') || 'tabCreate');
    } catch (e) {}

    $(document).on('click', '.mex-close', function () {
        $(this).closest('.mex-msg').remove();
    });

    // elements not hidden by the search filter
    function active($scope) {
        return $scope.find('.mex-el').not('.mex-filtered').find('.mex-el-check');
    }

    function setState(cb, $all) {
        var n = $all.filter(':checked').length;
        cb.checked = n > 0 && n === $all.length;
        cb.indeterminate = n > 0 && n < $all.length;
    }

    function update() {
        $('.mex-cat').each(function () {
            var $c = $(this);
            var $all = $c.find('.mex-el-check');
            var n = $all.filter(':checked').length;
            setState($c.find('.mex-cat-check')[0], $all);
            $c.find('.mex-cat-count').text(n + '/' + $all.length);
            $c.toggleClass('mex-has-sel', n > 0);
        });
        $('.mex-type-check').each(function () {
            setState(this, $('.mex-el-check[data-type="' + this.value + '"]'));
        });
        var $all = $('.mex-el-check');
        var total = $all.filter(':checked').length;
        if ($('#mexCheckAll').length) {
            setState($('#mexCheckAll')[0], $all);
        }
        $('#mexSelCount').text(total);
        $('#mexCreate').toggleClass('disabled', total === 0);
        scheduleDetect();
    }

    $(document).on('change', '.mex-el-check', update);
    $(document).on('change', '.mex-cat-check', function () {
        active($(this).closest('.mex-cat')).prop('checked', this.checked);
        update();
    });
    $(document).on('change', '.mex-type-check', function () {
        active($(document)).filter('[data-type="' + this.value + '"]').prop('checked', this.checked);
        update();
    });
    $('#mexCheckAll').on('change', function () {
        active($(document)).prop('checked', this.checked);
        update();
    });

    // open / close categories: the whole heading, as in Manage Elements (the checkbox only selects)
    function setOpen($cat, open) {
        $cat.toggleClass('mex-collapsed', !open);
        $cat.find('.mex-cat-arrow').toggleClass('fa-angle-down', open).toggleClass('fa-angle-right', !open);
    }
    $(document).on('click', '.mex-cat-head', function (e) {
        if ($(e.target).is('.mex-cat-check')) {
            return;
        }
        var $cat = $(this).closest('.mex-cat');
        setOpen($cat, $cat.hasClass('mex-collapsed'));
    });
    $('#mexExpandAll').on('click', function (e) {
        e.preventDefault();
        setOpen($('.mex-cat'), true);
    });
    $('#mexCollapseAll').on('click', function (e) {
        e.preventDefault();
        setOpen($('.mex-cat'), false);
    });

    // filter by name, caption and description
    $('#mexSearch').on('input keyup', function () {
        var q = $.trim(this.value).toLowerCase();
        $('.mex-el').each(function () {
            var show = q === '' || String($(this).attr('data-search')).indexOf(q) > -1;
            $(this).toggleClass('mex-filtered', !show);
        });
        $('.mex-type').each(function () {
            $(this).toggle($(this).find('.mex-el').not('.mex-filtered').length > 0);
        });
        $('.mex-cat').each(function () {
            var visible = $(this).find('.mex-el').not('.mex-filtered').length > 0;
            $(this).toggle(visible);
            if (q !== '' && visible) {
                setOpen($(this), true);
            }
        });
    });
    $('#mexSearch').on('keydown', function (e) {
        if (e.keyCode === 13) {
            e.preventDefault();
        }
    });

    // selection as one field: "chunks:1,2|snippets:5" (no max_input_vars limit)
    function selection() {
        var sel = {};
        $('.mex-el-check:checked').each(function () {
            var t = $(this).attr('data-type');
            (sel[t] = sel[t] || []).push(this.value);
        });
        var parts = [];
        $.each(sel, function (t, ids) {
            parts.push(t + ':' + ids.join(','));
        });
        return parts.join('|');
    }

    function run($a) {
        if (busy) {
            return false;
        }
        var opcode = $a.attr('data-opcode');
        if (opcode === 'create') {
            var sel = selection();
            if (sel === '') {
                window.alert(lang.nothing_selected || '');
                return false;
            }
            form.mex_sel.value = sel;
            form.mex_files.value = chosenFiles().join('\n');
        } else {
            form.mex_sel.value = '';
            form.mex_files.value = '';
        }
        var msg = $a.attr('data-confirm');
        if (msg && !window.confirm(msg)) {
            return false;
        }
        form.opcode.value = opcode;
        form.filename.value = $a.attr('data-file') || '';
        busy = true;
        if ($a.hasClass('btn-load')) {
            $a.html(spinner + text(lang.processing));
        }
        $('.message').html('<div class="mex-msg mex-info">' + spinner + text(lang.processing) + '</div>');
        $('html, body').scrollTop(0);
        form.submit();
        return false;
    }

    $(document).on('click', '[data-opcode]', function (e) {
        e.preventDefault();
        return run($(this));
    });
    // Enter in the archive name = create
    $(form).on('submit', function (e) {
        if (form.opcode.value === '') {
            e.preventDefault();
            if ($('#mexCreate').length) {
                run($('#mexCreate'));
            }
        }
    });

    // ------------------------------------------------------------------ files of assets/
    // files[path] = {on: in the archive, detected: found in the code, manual: changed by hand}
    var files = {};
    var $files = $('#mexFiles');
    var ajaxUrl = $files.attr('data-url') || '';
    var detectTimer = null;
    var lastSel = null;
    var detectReq = null;

    function chosenFiles() {
        var out = [];
        $.each(files, function (p, f) {
            if (f.on) {
                out.push(p);
            }
        });
        return out.sort();
    }

    // a folder or file is covered when one of its parent folders is in the archive
    function coveredBy(path) {
        var parts = path.split('/');
        for (var i = parts.length - 1; i > 1; i--) {
            var parent = parts.slice(0, i).join('/');
            if (files[parent] && files[parent].on) {
                return parent;
            }
        }
        return '';
    }

    function renderFiles() {
        var $list = $('#mexFilesList').empty();
        var paths = Object.keys(files).sort();
        if (!paths.length) {
            $list.append($('<li class="info mex-files-none">').text(lang.files_none || ''));
        }
        $.each(paths, function (i, p) {
            var f = files[p];
            var $li = $('<li class="mex-file">').attr('data-path', p).toggleClass('mex-file-off', !f.on);
            var $label = $('<label>');
            $label.append($('<input type="checkbox" class="mex-file-check">').prop('checked', f.on));
            $label.append(' <i class="fa ' + (f.dir === false ? 'fa-file-o' : 'fa-folder-o') + '"></i> ');
            $label.append($('<span>').text(p));
            $li.append($label);
            if (f.detected) {
                $li.append(' ').append($('<span class="mex-badge mex-badge-info">').text(lang.files_detected || ''));
            }
            $li.append(' ').append($('<a href="#" class="mex-file-remove"><i class="fa fa-times"></i></a>').attr('title', lang.files_remove || ''));
            $list.append($li);
        });
        // tree: checked items, and items inside a checked folder
        $('#mexTree .mex-node').each(function () {
            var p = $(this).attr('data-path');
            var $cb = $(this).children('.mex-node-row').find('.mex-node-check');
            if (!$cb.length) {
                return;
            }
            var parent = coveredBy(p);
            $cb.prop('checked', !!(parent || (files[p] && files[p].on))).prop('disabled', !!parent);
        });
    }

    function setFile(path, on, isDir) {
        if (!files[path]) {
            files[path] = {on: on, detected: false, manual: true, dir: isDir};
        } else {
            files[path].on = on;
            files[path].manual = true;
        }
        // a file added by hand and then unchecked in the tree leaves the list
        if (!on && !files[path].detected) {
            delete files[path];
        }
        renderFiles();
    }

    function status(msg) {
        $('#mexFilesStatus').html(msg ? spinner + text(msg) : '');
    }

    function scheduleDetect() {
        if (!$files.length) {
            return;
        }
        clearTimeout(detectTimer);
        detectTimer = setTimeout(detect, 500);
    }

    function detect() {
        var sel = selection();
        if (sel === lastSel) {
            return;
        }
        lastSel = sel;
        if (detectReq) {
            detectReq.abort();
        }
        if (sel === '') {
            applyDetected([], {});
            return;
        }
        status(lang.files_detecting);
        detectReq = $.ajax({
            url: ajaxUrl,
            type: 'POST',
            dataType: 'json',
            data: {mex_ajax: 'detect', mex_token: form.mex_token.value, mex_sel: sel}
        }).done(function (res) {
            applyDetected(res && res.paths ? res.paths : [], res && res.dirs ? res.dirs : {});
        }).always(function () {
            detectReq = null;
            status('');
        });
    }

    // found paths are checked; the ones no longer found leave, unless changed by hand
    function applyDetected(paths, dirs) {
        var found = {};
        $.each(paths, function (i, p) {
            found[p] = true;
            if (!files[p]) {
                files[p] = {on: true, detected: true, manual: false, dir: !dirs || dirs[p] !== false};
            } else {
                files[p].detected = true;
            }
        });
        $.each(Object.keys(files), function (i, p) {
            if (!found[p] && files[p].detected) {
                if (files[p].manual) {
                    files[p].detected = false;
                    if (!files[p].on) {
                        delete files[p];
                    }
                } else {
                    delete files[p];
                }
            }
        });
        renderFiles();
    }

    $(document).on('change', '.mex-file-check', function () {
        var p = $(this).closest('.mex-file').attr('data-path');
        if (files[p]) {
            files[p].on = this.checked;
            files[p].manual = true;
        }
        renderFiles();
    });
    $(document).on('click', '.mex-file-remove', function (e) {
        e.preventDefault();
        var p = $(this).closest('.mex-file').attr('data-path');
        if (files[p] && files[p].detected) {
            // found in the code: stays in the list, unchecked, so the detection does not add it again
            files[p].on = false;
            files[p].manual = true;
        } else {
            delete files[p];
        }
        renderFiles();
    });

    // tree, loaded one folder at a time
    function loadDir($node) {
        var $ul = $('<ul>').append($('<li class="info mex-tree-msg">').html(spinner + text(lang.files_loading)));
        $node.children('ul').remove();
        $node.append($ul).addClass('mex-loaded');
        $.ajax({
            url: ajaxUrl,
            type: 'GET',
            dataType: 'json',
            data: {mex_ajax: 'tree', mex_token: form.mex_token.value, path: $node.attr('data-path')}
        }).done(function (res) {
            $ul.empty();
            if (!res || !res.items) {
                $ul.append($('<li class="info mex-tree-msg">').text((res && res.error) || lang.files_error || ''));
                $node.removeClass('mex-loaded');
                return;
            }
            if (!res.items.length) {
                $ul.append($('<li class="info mex-tree-msg">').text(lang.files_empty_dir || ''));
            }
            $.each(res.items, function (i, it) {
                var $li = $('<li class="mex-node">').attr('data-path', it.path).toggleClass('mex-dir', it.dir);
                var $row = $('<div class="mex-node-row">');
                $row.append(it.dir ? '<i class="fa fa-angle-right fa-fw mex-node-arrow"></i>' : '<i class="fa fa-fw"></i>');
                $row.append('<input type="checkbox" class="mex-node-check" /> ');
                $row.append('<i class="fa ' + (it.dir ? 'fa-folder-o' : 'fa-file-o') + '"></i> ');
                $row.append($('<span class="mex-node-name">').text(it.name));
                if (!it.dir) {
                    $row.append(' ').append($('<small class="info">').text(size(it.size)));
                }
                $ul.append($li.append($row));
            });
            renderFiles();
        }).fail(function () {
            $ul.empty().append($('<li class="info mex-tree-msg">').text(lang.files_error || ''));
            $node.removeClass('mex-loaded');
        });
    }

    function size(b) {
        if (b >= 1048576) {
            return (Math.round(b / 10485.76) / 100) + ' MB';
        }
        if (b >= 1024) {
            return (Math.round(b / 102.4) / 10) + ' KB';
        }
        return b + ' B';
    }

    $(document).on('click', '#mexTree .mex-dir > .mex-node-row', function (e) {
        if ($(e.target).is('.mex-node-check')) {
            return;
        }
        var $node = $(this).parent();
        var open = !$node.hasClass('mex-open');
        $node.toggleClass('mex-open', open);
        $(this).find('.mex-node-arrow').toggleClass('fa-angle-down', open).toggleClass('fa-angle-right', !open);
        if (open && !$node.hasClass('mex-loaded')) {
            loadDir($node);
        }
    });
    $(document).on('change', '#mexTree .mex-node-check', function () {
        var $node = $(this).closest('.mex-node');
        setFile($node.attr('data-path'), this.checked, $node.hasClass('mex-dir'));
    });

    if ($files.length) {
        renderFiles();
        $('#mexTree > .mex-node > .mex-node-row').trigger('click');
    }

    if ($.fn.stupidtable) {
        var $table = $('#mexArchives');
        // the list arrives sorted by date, newest first
        $table.find('th.mex-sorted').data('sort-dir', 'desc');
        $table.stupidtable();
        $table.on('aftertablesort', function (e, data) {
            $table.find('th .mex-sort').attr('class', 'fa fa-sort mex-sort');
            $table.find('th').removeClass('mex-sorted');
            data.$th.addClass('mex-sorted').find('.mex-sort')
                .attr('class', 'fa ' + (data.direction === 'asc' ? 'fa-sort-asc' : 'fa-sort-desc') + ' mex-sort');
        });
    }
    update();
});
