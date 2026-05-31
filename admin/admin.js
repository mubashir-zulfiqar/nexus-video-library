/* global jQuery, nvlAdmin, nvlFolders */
(function ($) {
    'use strict';

    var ajaxUrl  = nvlAdmin.ajaxUrl;
    var nonce    = nvlAdmin.nonce;
    var activeId = null;
    var selectedIds = [];

    /* ── Helpers ──────────────────────────────────────────────────────────── */
    function notice(msg, type) {
        type = type || 'success';
        var $n = $('<div class="nvl-notice nvl-notice-' + type + '">' + msg + '</div>');
        $('#nvl-admin-root').prepend($n);
        setTimeout(function () { $n.fadeOut(300, function () { $(this).remove(); }); }, 3000);
    }

    function buildCard(v) {
        var thumb = v.thumb ? 'background-image:url(' + v.thumb + ')' : '';
        return $('<div class="nvl-card-item" data-id="' + v.id + '" data-folder-id="' + v.folder_id + '">' +
            '<div class="nvl-card-thumb" style="' + thumb + '">' +
                (v.duration ? '<span class="nvl-duration-badge">' + v.duration + '</span>' : '') +
                '<div class="nvl-card-actions">' +
                    '<button class="nvl-action-btn nvl-delete-btn" data-id="' + v.id + '" title="Delete">' +
                        '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 6h18M9 6V4h6v2M19 6l-1 14H6L5 6"/></svg>' +
                    '</button>' +
                '</div>' +
                '<div class="nvl-card-overlay"></div>' +
                '<label class="nvl-card-check-wrap" title="Select">' +
                    '<input type="checkbox" class="nvl-card-checkbox" data-id="' + v.id + '">' +
                    '<span class="nvl-card-check-mark"></span>' +
                '</label>' +
            '</div>' +
        '</div>');
    }

    function updateCard($card, v) {
        var thumb = v.thumb ? 'background-image:url(' + v.thumb + ')' : '';
        $card.find('.nvl-card-thumb').attr('style', thumb);
        $card.attr('data-folder-id', v.folder_id);
        $card.find('.nvl-duration-badge').text(v.duration || '');
    }

    /* ── Selection Management ─────────────────────────────────────────────── */
    function updateBulkBar() {
        var count = selectedIds.length;
        if (count > 0) {
            $('#nvl-btn-bulk-delete').text('Delete Selected (' + count + ')').show();
            $('#nvl-select-all-wrap').show();
        } else {
            $('#nvl-btn-bulk-delete').hide();
            $('#nvl-select-all-wrap').show(); // always show select-all if there are cards
        }
        // sync select-all checkbox
        var total = $('.nvl-card-item:visible').length;
        $('#nvl-select-all').prop('checked', count > 0 && count === total);
    }

    function toggleSelect(id, checked) {
        id = parseInt(id);
        if (checked) {
            if (selectedIds.indexOf(id) === -1) selectedIds.push(id);
        } else {
            selectedIds = selectedIds.filter(function (x) { return x !== id; });
        }
        updateBulkBar();
    }

    // Checkbox click inside card
    $(document).on('change', '.nvl-card-checkbox', function (e) {
        e.stopPropagation();
        toggleSelect($(this).data('id'), this.checked);
        $(this).closest('.nvl-card-item').toggleClass('nvl-selected', this.checked);
    });

    // Select-all
    $('#nvl-select-all').on('change', function () {
        var checked = this.checked;
        selectedIds = [];
        $('.nvl-card-item:visible').each(function () {
            var id = parseInt($(this).data('id'));
            $(this).toggleClass('nvl-selected', checked);
            $(this).find('.nvl-card-checkbox').prop('checked', checked);
            if (checked) selectedIds.push(id);
        });
        updateBulkBar();
    });

    /* ── Bulk Delete ──────────────────────────────────────────────────────── */
    $('#nvl-btn-bulk-delete').on('click', function () {
        if (!selectedIds.length) return;
        if (!confirm('Delete ' + selectedIds.length + ' selected video(s)? This cannot be undone.')) return;

        var ids = selectedIds.slice();
        var $btn = $(this).prop('disabled', true).text('Deleting…');
        var done = 0;
        var failed = 0;

        function next() {
            if (!ids.length) {
                $btn.prop('disabled', false);
                selectedIds = [];
                updateBulkBar();
                notice(done + ' video(s) deleted.' + (failed ? ' ' + failed + ' failed.' : ''));
                return;
            }
            var id = ids.shift();
            $.post(ajaxUrl, { action: 'nvl_delete_video', nonce: nonce, id: id }, function (res) {
                if (res.success) {
                    done++;
                    $('.nvl-card-item[data-id="' + id + '"]').remove();
                    if (activeId === id) {
                        activeId = null;
                        $('#nvl-dp-fields').hide();
                        $('#nvl-dp-placeholder').show();
                        $('#nvl-dp-current-id').val('');
                    }
                } else {
                    failed++;
                }
                next();
            });
        }
        next();
    });

    /* ── Add Form Toggle ──────────────────────────────────────────────────── */
    $('#nvl-btn-add-videos').on('click', function () {
        $('#nvl-add-form-wrap').slideToggle(200);
    });
    $('#nvl-vf-cancel').on('click', function () {
        $('#nvl-add-form-wrap').slideUp(200);
        $('#nvl-vf-urls').val('');
    });

    // Show/hide new folder name field
    $('#nvl-vf-folder').on('change', function () {
        var show = $(this).val() === '';
        $('#nvl-new-folder-label, #nvl-vf-new-folder').toggle(show);
    }).trigger('change');

    /* ── Add Videos Submit ────────────────────────────────────────────────── */
    $('#nvl-vf-submit').on('click', function () {
        var urls      = $.trim($('#nvl-vf-urls').val());
        var folderId  = $('#nvl-vf-folder').val();
        var newFolder = $('#nvl-vf-new-folder').val();

        if (!urls) { notice('Please enter at least one URL.', 'error'); return; }

        var $btn = $(this).prop('disabled', true).text('Adding…');

        $.post(ajaxUrl, {
            action:     'nvl_add_videos',
            nonce:      nonce,
            urls:       urls,
            folder_id:  folderId,
            new_folder: newFolder,
        }, function (res) {
            $btn.prop('disabled', false).text('Add Videos');
            if (!res.success) { notice(res.data || 'Error.', 'error'); return; }

            var created    = res.data.created;
            var newFolderId   = res.data.folder_id;
            var folderName = res.data.folder_name;

            if (!created.length) { notice('No new videos added (duplicates filtered).', 'error'); return; }

            $('#nvl-video-grid .nvl-empty-state').remove();
            created.forEach(function (v) {
                $('#nvl-video-grid').prepend(buildCard(v));
            });

            // Inject new folder into selects if brand-new
            if (folderName && newFolderId) {
                var exists = $('#nvl-filter-folder-select option[value="' + newFolderId + '"]').length;
                if (!exists) {
                    var $opt = $('<option>').val(newFolderId).text(folderName);
                    $('#nvl-filter-folder-select, #nvl-dp-folder, #nvl-vf-folder').append($opt.clone());
                }
            }

            notice(created.length + ' video(s) added successfully!');
            $('#nvl-add-form-wrap').slideUp(200);
            $('#nvl-vf-urls').val('');
            $('#nvl-vf-new-folder').val('');
            $('#nvl-vf-folder').val('').trigger('change');
        });
    });

    /* ── Folder Filter (dropdown only) ────────────────────────────────────── */
    function filterGrid() {
        var fid    = parseInt($('#nvl-filter-folder-select').val()) || 0;
        var search = $.trim($('#nvl-search-input').val()).toLowerCase();

        // Show/hide delete-folder button
        if (fid) {
            $('#nvl-btn-delete-folder').show().data('folder-id', fid);
        } else {
            $('#nvl-btn-delete-folder').hide();
        }

        $('.nvl-card-item').each(function () {
            var cardFid     = parseInt($(this).data('folder-id')) || 0;
            var title       = $(this).attr('title') || '';
            var matchFold   = !fid || cardFid === fid;
            var matchSearch = !search || title.toLowerCase().includes(search);
            $(this).toggle(matchFold && matchSearch);
        });

        // Reset selection on filter
        selectedIds = [];
        $('.nvl-card-item').removeClass('nvl-selected');
        $('.nvl-card-checkbox').prop('checked', false);
        updateBulkBar();
    }

    $('#nvl-filter-folder-select').on('change', filterGrid);
    $('#nvl-search-btn').on('click', filterGrid);
    $('#nvl-search-input').on('keydown', function (e) { if (e.key === 'Enter') filterGrid(); });

    /* ── Delete Folder ────────────────────────────────────────────────────── */
    $('#nvl-btn-delete-folder').on('click', function () {
        var fid        = $(this).data('folder-id');
        var $opt       = $('#nvl-filter-folder-select option[value="' + fid + '"]');
        var folderName = $opt.text();
        var videoCount = parseInt($('#nvl-video-grid .nvl-card-item[data-folder-id="' + fid + '"]:not([style*="display: none"])').length) ||
                         parseInt($('#nvl-video-grid .nvl-card-item[data-folder-id="' + fid + '"]').length);

        var msg = 'Delete the folder "' + folderName + '"?';
        if (videoCount > 0) {
            msg = '⚠️ The folder "' + folderName + '" contains ' + videoCount + ' video(s).\n\n' +
                  'Deleting it will permanently remove the folder AND all its videos.\n\nContinue?';
        }

        if (!confirm(msg)) return;

        var $btn = $(this).prop('disabled', true).text('Deleting…');
        $.post(ajaxUrl, {
            action:    'nvl_delete_folder',
            nonce:     nonce,
            folder_id: fid,
        }, function (res) {
            $btn.prop('disabled', false).text('Delete Folder');
            if (!res.success) { notice(res.data || 'Delete failed.', 'error'); return; }

            // Remove cards
            $('#nvl-video-grid .nvl-card-item[data-folder-id="' + fid + '"]').remove();

            // Remove from all selects
            $('select option[value="' + fid + '"]').remove();

            // Clear detail panel if it was showing a video from that folder
            if (activeId) {
                activeId = null;
                $('#nvl-dp-fields').hide();
                $('#nvl-dp-placeholder').show();
            }

            // Reset dropdown + hide delete button
            $('#nvl-filter-folder-select').val('').trigger('change');
            $('#nvl-btn-delete-folder').hide();

            notice('Folder "' + folderName + '" and its ' + res.data.deleted_videos + ' video(s) deleted.');
        });
    });

    /* ── Card Click → Detail Panel ────────────────────────────────────────── */
    $(document).on('click', '.nvl-card-item', function (e) {
        if ($(e.target).closest('.nvl-delete-btn, .nvl-card-check-wrap').length) return;

        var id = $(this).data('id');
        if (activeId === id) return;

        activeId = id;
        $('.nvl-card-item').removeClass('selected');
        $(this).addClass('selected');

        $.post(ajaxUrl, { action: 'nvl_get_videos', nonce: nonce }, function (res) {
            if (!res.success) return;
            var v = res.data.videos.find(function (x) { return x.id === id; });
            if (!v) return;
            populateDetailPanel(v);
        });
    });

    function populateDetailPanel(v) {
        $('#nvl-dp-title').val(v.title);
        $('#nvl-dp-url').text(v.url);
        $('#nvl-dp-duration').text(v.duration || '—');
        $('#nvl-dp-order').val(v.order);
        $('#nvl-dp-folder').val(v.folder_id);
        $('#nvl-dp-current-id').val(v.id);

        var $thumb = $('#nvl-dp-thumb-img');
        $thumb.css('background-image', v.thumb ? 'url(' + v.thumb + ')' : '');

        $('#nvl-dp-placeholder').hide();
        $('#nvl-dp-fields').show();
    }

    /* ── Detail Panel: Save ───────────────────────────────────────────────── */
    $('#nvl-dp-save').on('click', function () {
        var id = $('#nvl-dp-current-id').val();
        if (!id) return;

        var $btn = $(this).prop('disabled', true).text('Saving…');
        $.post(ajaxUrl, {
            action:    'nvl_save_video',
            nonce:     nonce,
            id:        id,
            title:     $('#nvl-dp-title').val(),
            folder_id: $('#nvl-dp-folder').val(),
            order:     $('#nvl-dp-order').val(),
        }, function (res) {
            $btn.prop('disabled', false).text('Save');
            if (!res.success) { notice(res.data || 'Save failed.', 'error'); return; }
            updateCard($('.nvl-card-item[data-id="' + res.data.id + '"]'), res.data);
            notice('Saved!');
        });
    });

    /* ── Detail Panel: Refresh Meta ───────────────────────────────────────── */
    $('#nvl-dp-refresh').on('click', function () {
        var id = $('#nvl-dp-current-id').val();
        if (!id) return;

        var $btn = $(this).prop('disabled', true).text('Refreshing…');
        $.post(ajaxUrl, { action: 'nvl_refresh_meta', nonce: nonce, id: id }, function (res) {
            $btn.prop('disabled', false).text('Refresh Meta');
            if (!res.success) { notice(res.data || 'Failed.', 'error'); return; }
            populateDetailPanel(res.data);
            updateCard($('.nvl-card-item[data-id="' + res.data.id + '"]'), res.data);
            notice('Metadata refreshed!');
        });
    });

    /* ── Delete (inline & panel) ──────────────────────────────────────────── */
    function deleteVideo(id) {
        if (!confirm('Delete this video? This cannot be undone.')) return;
        $.post(ajaxUrl, { action: 'nvl_delete_video', nonce: nonce, id: id }, function (res) {
            if (!res.success) { notice(res.data || 'Delete failed.', 'error'); return; }
            $('.nvl-card-item[data-id="' + id + '"]').remove();
            selectedIds = selectedIds.filter(function (x) { return x !== id; });
            updateBulkBar();
            if (activeId === id) {
                activeId = null;
                $('#nvl-dp-fields').hide();
                $('#nvl-dp-placeholder').show();
                $('#nvl-dp-current-id').val('');
            }
            notice('Video deleted.');
        });
    }

    $(document).on('click', '.nvl-delete-btn', function (e) {
        e.stopPropagation();
        deleteVideo($(this).data('id'));
    });
    $('#nvl-dp-delete').on('click', function () {
        var id = $('#nvl-dp-current-id').val();
        if (id) deleteVideo(parseInt(id));
    });

    /* ── Init ─────────────────────────────────────────────────────────────── */
    updateBulkBar();

}(jQuery));
