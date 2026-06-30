(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined') {
        return;
    }

    var state = {
        status: 'all',
        videoId: '',
        memberId: '',
        search: '',
        page: 1
    };

    var commentsById = {};

    function getNonce(key) {
        return doaAcademy.nonces && doaAcademy.nonces[key] ? doaAcademy.nonces[key] : '';
    }

    function ajaxPost(action, nonceKey, data) {
        var payload = $.extend({}, data || {});

        payload.action = action;
        payload.nonce = getNonce(nonceKey);

        return $.ajax({
            url: doaAcademy.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            data: payload
        });
    }

    function escapeHtml(text) {
        return $('<span>').text(text || '').html();
    }

    function statusBadge(status) {
        var cls = 'dro-status-pending';
        var label = status;

        if (status === 'approved') {
            cls = 'dro-status-active';
            label = 'Approved';
        } else if (status === 'rejected') {
            cls = 'dro-status-suspended';
            label = 'Rejected';
        } else if (status === 'pending') {
            label = 'Pending';
        }

        return '<span class="dro-status-badge ' + cls + '">' + escapeHtml(label) + '</span>';
    }

    function updatePendingBadges(count) {
        var $badges = $('.dro-sidebar-nav a[href*="admin-comments"] .dro-sidebar-count, .dro-sidebar-nav a[href*="academy-admin-comments"] .dro-sidebar-count');

        if (!$badges.length) {
            return;
        }

        if (count > 0) {
            $badges.text(count).show();
        } else {
            $badges.hide();
        }
    }

    function renderRow(comment) {
        var actions = '';

        if (comment.status === 'pending') {
            actions += '<button type="button" class="dro-action-btn dro-action-approve" data-comment-id="' + comment.id + '"><i class="fas fa-check"></i> Approve</button>';
            actions += '<button type="button" class="dro-action-btn dro-action-reject" data-comment-id="' + comment.id + '"><i class="fas fa-times"></i> Reject</button>';
        } else if (comment.status === 'approved') {
            actions += '<button type="button" class="dro-action-btn dro-action-reject" data-comment-id="' + comment.id + '"><i class="fas fa-times"></i> Reject</button>';
        } else if (comment.status === 'rejected') {
            actions += '<button type="button" class="dro-action-btn dro-action-approve" data-comment-id="' + comment.id + '"><i class="fas fa-check"></i> Approve</button>';
        }

        actions += '<button type="button" class="dro-action-btn dro-action-view dro-action-view-comment" data-comment-id="' + comment.id + '"><i class="far fa-eye"></i> View</button>';
        actions += '<button type="button" class="dro-action-btn dro-action-delete dro-admin-delete-comment" data-comment-id="' + comment.id + '"><i class="fas fa-trash-alt"></i> Delete</button>';

        var commentText = comment.comment;
        if (comment.is_reply) {
            commentText = '[Reply] ' + commentText;
        }

        var preview = commentText.length > 72 ? commentText.substring(0, 72) + '…' : commentText;

        return '<tr class="dro-admin-comment-row" data-comment-id="' + comment.id + '" data-comment-status="' + escapeHtml(comment.status) + '">' +
            '<td data-label="Select"><input type="checkbox" class="dro-admin-comment-check" value="' + comment.id + '"></td>' +
            '<td data-label="Member"><strong>' + escapeHtml(comment.member.name) + '</strong></td>' +
            '<td data-label="Video">' + escapeHtml(comment.video_title) + '</td>' +
            '<td data-label="Comment"><span class="dro-admin-comment-text dro-admin-comment-preview">' + escapeHtml(preview) + '</span></td>' +
            '<td data-label="Status">' + statusBadge(comment.status) + '</td>' +
            '<td data-label="Date">' + escapeHtml(comment.time_ago) + '</td>' +
            '<td data-label="Actions" class="dro-admin-actions">' + actions + '</td>' +
        '</tr>';
    }

    function loadComments() {
        var $tbody = $('#dro-admin-comments-list');

        if ($tbody.length) {
            $tbody.empty();
        }

        ajaxPost('doa_admin_get_comments', 'admin_comments', {
            status: state.status,
            video_id: state.videoId,
            member_id: state.memberId,
            search: state.search,
            page: state.page
        }).done(function (response) {
            if (!response || !response.success) {
                return;
            }

            var data = response.data || {};
            commentsById = {};

            $tbody.empty();

            (data.comments || []).forEach(function (comment) {
                commentsById[comment.id] = comment;
                $tbody.append(renderRow(comment));
            });

            $('#dro-admin-comments-count').text(((data.pagination && data.pagination.total) || 0) + ' total');
            updatePendingBadges(data.pending_count || 0);
            $('#dro-admin-comment-select-all, #dro-admin-comment-head-check').prop('checked', false);
        });
    }

    function loadFilters() {
        ajaxPost('doa_admin_comment_filters', 'admin_comment_filters').done(function (response) {
            if (!response || !response.success) {
                return;
            }

            var data = response.data || {};
            var $video = $('#dro-admin-comment-video-filter');
            var $member = $('#dro-admin-comment-member-filter');

            (data.videos || []).forEach(function (video) {
                $video.append($('<option>', { value: video.id, text: video.title }));
            });

            (data.members || []).forEach(function (member) {
                $member.append($('<option>', { value: member.id, text: member.name }));
            });
        });
    }

    function getSelectedIds() {
        var ids = [];

        $('.dro-admin-comment-check:checked').each(function () {
            ids.push(parseInt($(this).val(), 10));
        });

        return ids;
    }

    function bulkAction(action) {
        var ids = getSelectedIds();

        if (!ids.length) {
            window.alert('Select at least one comment.');
            return;
        }

        if (action === 'delete' && !window.confirm('Delete selected comments permanently?')) {
            return;
        }

        ajaxPost('doa_admin_bulk_comments', 'admin_bulk_comments', {
            bulk_action: action,
            comment_ids: ids
        }).done(function (response) {
            if (!response || !response.success) {
                window.alert((response && response.data && response.data.message) || 'Bulk action failed.');
                return;
            }

            loadComments();
        });
    }

    function openCommentViewModal(commentId) {
        var comment = commentsById[commentId];
        var $modal = $('#dro-comment-view-modal');

        if (!$modal.length || !comment) {
            return;
        }

        var bodyText = comment.comment || '';
        if (comment.is_reply) {
            bodyText = '[Reply] ' + bodyText;
        }

        $('#dro-comment-view-title').text('Comment on "' + (comment.video_title || 'Video') + '"');
        $('#dro-comment-view-meta').html(
            '<p><strong>' + escapeHtml(comment.member && comment.member.name ? comment.member.name : 'Member') + '</strong></p>' +
            '<p>' + statusBadge(comment.status) + ' · ' + escapeHtml(comment.time_ago || '') + '</p>'
        );
        $('#dro-comment-view-body').text(bodyText);
        $modal.removeAttr('hidden').addClass('is-open').css('display', 'flex');
        $('body').addClass('doa-modal-open');
    }

    function closeCommentViewModal() {
        $('#dro-comment-view-modal').attr('hidden', 'hidden').removeClass('is-open').hide();
        $('body').removeClass('doa-modal-open');
    }

    function disableDemoHandlers() {
        $(document).off('click', '#dro-admin-comment-filters .dro-filter-btn');
        $(document).off('input', '#dro-admin-comment-search');
        $(document).off('click', '.dro-admin-delete-comment');
    }

    function init() {
        if (!$('[data-doa-admin-comments="1"]').length) {
            return;
        }

        disableDemoHandlers();
        loadFilters();
        loadComments();

        $(document).on('click', '#dro-admin-comment-filters .dro-filter-btn', function () {
            $('#dro-admin-comment-filters .dro-filter-btn').removeClass('active');
            $(this).addClass('active');
            state.status = $(this).data('comment-filter') || 'all';
            state.page = 1;
            loadComments();
        });

        $(document).on('input', '#dro-admin-comment-search', function () {
            state.search = $.trim($(this).val());
            state.page = 1;
            loadComments();
        });

        $(document).on('change', '#dro-admin-comment-video-filter', function () {
            state.videoId = $(this).val();
            state.page = 1;
            loadComments();
        });

        $(document).on('change', '#dro-admin-comment-member-filter', function () {
            state.memberId = $(this).val();
            state.page = 1;
            loadComments();
        });

        $(document).on('click', '.dro-action-approve', function () {
            ajaxPost('doa_admin_approve_comment', 'admin_approve_comment', {
                comment_id: $(this).data('comment-id')
            }).done(function (response) {
                if (response && response.success) {
                    loadComments();
                }
            });
        });

        $(document).on('click', '.dro-action-reject', function () {
            ajaxPost('doa_admin_reject_comment', 'admin_reject_comment', {
                comment_id: $(this).data('comment-id')
            }).done(function (response) {
                if (response && response.success) {
                    loadComments();
                }
            });
        });

        $(document).on('click', '.dro-action-view-comment', function (e) {
            e.preventDefault();
            openCommentViewModal(parseInt($(this).data('comment-id'), 10));
        });

        $(document).on('click', '[data-doa-close-comment-view]', function () {
            closeCommentViewModal();
        });

        $(document).on('click', '.dro-admin-delete-comment', function () {
            if (!window.confirm('Delete this comment permanently?')) {
                return;
            }

            ajaxPost('doa_admin_delete_comment', 'admin_delete_comment', {
                comment_id: $(this).data('comment-id')
            }).done(function (response) {
                if (response && response.success) {
                    loadComments();
                }
            });
        });

        $(document).on('change', '#dro-admin-comment-select-all, #dro-admin-comment-head-check', function () {
            var checked = $(this).is(':checked');
            $('.dro-admin-comment-check').prop('checked', checked);
            $('#dro-admin-comment-select-all, #dro-admin-comment-head-check').prop('checked', checked);
        });

        $(document).on('click', '#dro-admin-bulk-approve', function () {
            bulkAction('approve');
        });

        $(document).on('click', '#dro-admin-bulk-reject', function () {
            bulkAction('reject');
        });

        $(document).on('click', '#dro-admin-bulk-delete', function () {
            bulkAction('delete');
        });
    }

    $(function () {
        init();
    });
}(jQuery));
