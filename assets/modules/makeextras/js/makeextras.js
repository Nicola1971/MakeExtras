/* MakeExtras 1.0.0 */
jQuery(function ($) {
    var busy = false;
    var spinner = '<span class="spinner"><i class="fa fa-spinner fa-spin"></i></span> ';
    var lang = (typeof mexLang === 'object' && mexLang) ? mexLang : {};
    var form = document.getElementById('mexForm');

    function text(s) {
        return $('<span>').text(s || '').html();
    }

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
        } else {
            form.mex_sel.value = '';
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
        $('.message').html('<div class="alert alert-progress">' + spinner + text(lang.processing) + '</div>');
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
