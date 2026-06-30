(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined') {
        return;
    }

    var commentState = {
        page: 1,
        videoId: 0
    };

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

    function renderAvatar(member) {
        if (member && member.avatar) {
            return '<span class="dro-comment-avatar has-photo"><img class="dro-avatar-img" src="' + escapeHtml(member.avatar) + '" alt=""></span>';
        }

        return '<span class="dro-comment-avatar">' + escapeHtml((member && member.initials) || 'DO') + '</span>';
    }

    function buildReplyActions(replyId, parentId) {
        return '<div class="dro-comment-actions">' +
            '<button type="button" class="dro-comment-reply-btn" data-target="' + escapeHtml(replyId) + '"><i class="fas fa-reply"></i> Reply</button>' +
            '<button type="button" class="dro-comment-delete-btn" data-comment-id="' + escapeHtml(String(parentId)) + '"><i class="fas fa-trash-alt"></i> Delete</button>' +
        '</div>' +
        '<div class="dro-reply-form-wrap dro-reply-form-hidden" id="' + escapeHtml(replyId) + '">' +
            '<textarea class="form_control dro-reply-textarea" placeholder="Write a reply..." rows="2" maxlength="500"></textarea>' +
            '<button type="button" class="main-btn primary-btn dro-post-reply-btn" data-parent="' + escapeHtml(String(parentId)) + '">Post Reply</button>' +
        '</div>' +
        '<div class="dro-comment-replies"></div>';
    }

    function buildCommentActions(comment) {
        var replyId = 'reply-c' + comment.id;
        var actions = '<div class="dro-comment-actions">';

        if (comment.parent_id === 0) {
            actions += '<button type="button" class="dro-comment-reply-btn" data-target="' + escapeHtml(replyId) + '"><i class="fas fa-reply"></i> Reply</button>';
        }

        if (comment.can_delete) {
            actions += '<button type="button" class="dro-comment-delete-btn" data-comment-id="' + escapeHtml(String(comment.id)) + '"><i class="fas fa-trash-alt"></i> Delete</button>';
        }

        actions += '</div>';

        if (comment.parent_id === 0) {
            actions += '<div class="dro-reply-form-wrap dro-reply-form-hidden" id="' + escapeHtml(replyId) + '">' +
                '<textarea class="form_control dro-reply-textarea" placeholder="Write a reply..." rows="2" maxlength="500"></textarea>' +
                '<button type="button" class="main-btn primary-btn dro-post-reply-btn" data-parent="' + escapeHtml(String(comment.id)) + '">Post Reply</button>' +
            '</div>' +
            '<div class="dro-comment-replies"></div>';
        }

        return actions;
    }

    function renderReply(comment) {
        return '<div class="dro-comment-item dro-comment-reply" data-comment-id="' + escapeHtml(String(comment.id)) + '">' +
            renderAvatar(comment.member) +
            '<div class="dro-comment-body">' +
                '<div class="dro-comment-head"><strong>' + escapeHtml(comment.member.name) + '</strong><span>' + escapeHtml(comment.time_ago) + '</span></div>' +
                '<p>' + escapeHtml(comment.comment) + '</p>' +
                (comment.can_delete
                    ? '<div class="dro-comment-actions"><button type="button" class="dro-comment-delete-btn" data-comment-id="' + escapeHtml(String(comment.id)) + '"><i class="fas fa-trash-alt"></i> Delete</button></div>'
                    : '') +
            '</div>' +
        '</div>';
    }

    function renderComment(comment) {
        var replyId = 'reply-c' + comment.id;
        var repliesHtml = '';

        (comment.replies || []).forEach(function (reply) {
            repliesHtml += renderReply(reply);
        });

        var actions = '<div class="dro-comment-actions">';
        actions += '<button type="button" class="dro-comment-reply-btn" data-target="' + escapeHtml(replyId) + '"><i class="fas fa-reply"></i> Reply</button>';

        if (comment.can_delete) {
            actions += '<button type="button" class="dro-comment-delete-btn" data-comment-id="' + escapeHtml(String(comment.id)) + '"><i class="fas fa-trash-alt"></i> Delete</button>';
        }

        actions += '</div>';
        actions += '<div class="dro-reply-form-wrap dro-reply-form-hidden" id="' + escapeHtml(replyId) + '">' +
            '<textarea class="form_control dro-reply-textarea" placeholder="Write a reply..." rows="2" maxlength="500"></textarea>' +
            '<button type="button" class="main-btn primary-btn dro-post-reply-btn" data-parent="' + escapeHtml(String(comment.id)) + '">Post Reply</button>' +
        '</div>';
        actions += '<div class="dro-comment-replies">' + repliesHtml + '</div>';

        return '<div class="dro-comment-item" data-comment-id="' + escapeHtml(String(comment.id)) + '">' +
            renderAvatar(comment.member) +
            '<div class="dro-comment-body">' +
                '<div class="dro-comment-head"><strong>' + escapeHtml(comment.member.name) + '</strong><span>' + escapeHtml(comment.time_ago) + '</span></div>' +
                '<p>' + escapeHtml(comment.comment) + '</p>' +
                actions +
            '</div>' +
        '</div>';
    }

    function updateCommentCount(total) {
        $('.dro-comment-count').text('(' + total + ')');
        $('#dro-video-comment-count').html('<i class="far fa-comment"></i> ' + total + ' comments');
    }

    function renderPagination(pagination) {
        var $nav = $('#dro-comment-pagination');

        if (!$nav.length || !pagination || pagination.pages <= 1) {
            if ($nav.length) {
                $nav.hide().attr('hidden', 'hidden');
            }
            return;
        }

        var current = pagination.page;
        var pages = pagination.pages;
        var html = '<ul class="pagination justify-content-center">';

        html += '<li class="page-item' + (current <= 1 ? ' disabled' : '') + '">';
        html += current <= 1
            ? '<span class="page-link"><i class="fas fa-chevron-left"></i></span>'
            : '<a class="page-link" href="#" data-page="' + (current - 1) + '"><i class="fas fa-chevron-left"></i></a>';
        html += '</li>';

        for (var i = 1; i <= pages; i++) {
            html += i === current
                ? '<li class="page-item active"><span class="page-link">' + i + '</span></li>'
                : '<li class="page-item"><a class="page-link" href="#" data-page="' + i + '">' + i + '</a></li>';
        }

        html += '<li class="page-item' + (current >= pages ? ' disabled' : '') + '">';
        html += current >= pages
            ? '<span class="page-link"><i class="fas fa-chevron-right"></i></span>'
            : '<a class="page-link" href="#" data-page="' + (current + 1) + '"><i class="fas fa-chevron-right"></i></a>';
        html += '</li></ul>';

        $nav.html(html).removeAttr('hidden').show();
    }

    function loadComments() {
        if (!commentState.videoId) {
            return;
        }

        var $list = $('#dro-comment-list');
        $list.html('<p class="doa-admin-loading-note">Loading comments...</p>');

        ajaxPost('doa_get_video_comments', 'get_comments', {
            video_id: commentState.videoId,
            page: commentState.page
        }).done(function (response) {
            if (!response || !response.success) {
                $list.html('<p class="doa-admin-loading-note">Could not load comments.</p>');
                return;
            }

            var data = response.data || {};

            $list.empty();

            if (!(data.comments || []).length) {
                $list.html('<p class="doa-admin-loading-note">No comments yet. Be the first to comment.</p>');
            } else {
                (data.comments || []).forEach(function (comment) {
                    $list.append(renderComment(comment));
                });
            }

            updateCommentCount((data.pagination && data.pagination.total) || 0);
            renderPagination(data.pagination || {});
        }).fail(function () {
            $list.html('<p class="doa-admin-loading-note">Could not load comments.</p>');
        });
    }

    function showSuccess(message) {
        var $success = $('#dro-comment-success');

        if (!$success.length) {
            return;
        }

        $success.find('span').text(message || 'Comment submitted for review.');
        $success.removeAttr('hidden').fadeIn(200);

        setTimeout(function () {
            $success.fadeOut(300);
        }, 4000);
    }

    function disableDemoHandlers() {
        $(document).off('submit', '#dro-comment-form');
        $(document).off('click', '.dro-post-reply-btn');
    }

    function initComments() {
        var $main = $('[data-doa-single-video="1"]');

        if (!$main.length || !$('#dro-comment-form').length) {
            return;
        }

        commentState.videoId = parseInt($main.data('doa-video-id'), 10) || 0;

        if (!commentState.videoId) {
            return;
        }

        disableDemoHandlers();
        loadComments();

        $(document).on('submit', '#dro-comment-form', function (e) {
            e.preventDefault();

            var text = $.trim($('#dro-comment-input').val());

            if (!text) {
                return;
            }

            ajaxPost('doa_submit_comment', 'submit_comment', {
                video_id: commentState.videoId,
                comment: text
            }).done(function (response) {
                if (!response || !response.success) {
                    window.alert((response && response.data && response.data.message) || 'Could not submit comment.');
                    return;
                }

                $('#dro-comment-input').val('');
                showSuccess(response.data.message);
            }).fail(function (xhr) {
                var message = (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Could not submit comment.';
                window.alert(message);
            });
        });

        $(document).on('click', '.dro-post-reply-btn', function () {
            var $form = $(this).closest('.dro-reply-form-wrap');
            var text = $.trim($form.find('.dro-reply-textarea').val());
            var parentId = parseInt($(this).data('parent'), 10) || 0;

            if (!text || !parentId) {
                return;
            }

            ajaxPost('doa_submit_comment', 'submit_comment', {
                video_id: commentState.videoId,
                parent_id: parentId,
                comment: text
            }).done(function (response) {
                if (!response || !response.success) {
                    window.alert((response && response.data && response.data.message) || 'Could not submit reply.');
                    return;
                }

                $form.find('.dro-reply-textarea').val('');
                $form.addClass('dro-reply-form-hidden');
                showSuccess(response.data.message);
            }).fail(function (xhr) {
                var message = (xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message) || 'Could not submit reply.';
                window.alert(message);
            });
        });

        $(document).on('click', '.dro-comment-delete-btn', function () {
            if (!window.confirm('Delete this comment?')) {
                return;
            }

            var commentId = parseInt($(this).data('comment-id'), 10) || 0;
            var $item = $(this).closest('.dro-comment-item');

            ajaxPost('doa_delete_comment', 'delete_comment', {
                comment_id: commentId
            }).done(function (response) {
                if (!response || !response.success) {
                    window.alert((response && response.data && response.data.message) || 'Could not delete comment.');
                    return;
                }

                $item.fadeOut(200, function () {
                    $(this).remove();
                    loadComments();
                });
            });
        });

        $(document).on('click', '.dro-comment-reply-btn', function () {
            var targetId = $(this).data('target');
            var $form = $('#' + targetId);

            $('.dro-reply-form-wrap').not($form).addClass('dro-reply-form-hidden');
            $form.toggleClass('dro-reply-form-hidden');

            if (!$form.hasClass('dro-reply-form-hidden')) {
                $form.find('.dro-reply-textarea').focus();
            }
        });

        $(document).on('click', '#dro-comment-pagination .page-link[data-page]', function (e) {
            e.preventDefault();
            commentState.page = parseInt($(this).data('page'), 10) || 1;
            loadComments();
        });
    }

    $(function () {
        initComments();
    });
}(jQuery));
