(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined') {
        return;
    }

    var state = {
        type: 'all',
        page: 1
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

    function updateBadges(count) {
        var $badges = $('.dro-topbar-notify-badge, .dro-sidebar-nav a[href*="notifications"] .dro-sidebar-count, .dro-sidebar-nav a[href*="academy-notifications"] .dro-sidebar-count');

        if (count > 0) {
            $badges.text(count).show();
            $('.dro-notify-dropdown-count').text(count + ' new').show();
        } else {
            $badges.text('').hide();
            $('.dro-notify-dropdown-count').text('').hide();
        }
    }

    function renderItem(item) {
        var unreadClass = item.is_read ? '' : ' unread';

        return '<div class="dro-notification-item dro-notif-centre-item' + unreadClass + '" data-notif-type="' + escapeHtml(item.type) + '" data-notification-id="' + item.id + '" style="position:relative;">' +
            '<div class="dro-notif-icon ' + escapeHtml(item.icon_class || 'dro-notif-grey') + '"><i class="' + escapeHtml(item.icon || 'fas fa-bell') + '"></i></div>' +
            '<div class="dro-notif-content">' +
                '<p class="dro-notif-text"><strong>' + escapeHtml(item.title) + '</strong> ' + escapeHtml(item.message) + '</p>' +
                '<span class="dro-notif-time">' + escapeHtml(item.time_ago) + '</span>' +
            '</div>' +
            '<button type="button" class="dro-notif-delete-btn" data-notification-id="' + item.id + '" aria-label="Delete notification" style="position:absolute;top:16px;right:16px;border:0;background:transparent;color:#999;"><i class="fas fa-trash-alt"></i></button>' +
        '</div>';
    }

    function renderPagination(pagination) {
        var $nav = $('#dro-notif-pagination');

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

    function loadNotifications() {
        var $list = $('#dro-notif-list');

        if ($list.length) {
            $list.html('<p class="doa-admin-loading-note">Loading notifications...</p>');
        }

        ajaxPost('doa_get_notifications', 'notifications', {
            page: state.page,
            type: state.type
        }).done(function (response) {
            if (!response || !response.success) {
                return;
            }

            var data = response.data || {};
            var $list = $('#dro-notif-list');

            $list.empty();

            if (!(data.notifications || []).length) {
                $list.append('<p class="dro-empty-state">No notifications yet.</p>');
            } else {
                data.notifications.forEach(function (item) {
                    $list.append(renderItem(item));
                });
            }

            updateBadges(data.unread_count || 0);
            renderPagination(data.pagination || {});
        });
    }

    function disableDemoHandlers() {
        $(document).off('click', '#dro-notif-filters .dro-filter-btn');
        $(document).off('click', '#dro-mark-all-read');
    }

    function init() {
        if (!$('[data-doa-notifications="1"]').length) {
            return;
        }

        disableDemoHandlers();
        loadNotifications();

        $(document).on('click', '#dro-notif-filters .dro-filter-btn', function () {
            $('#dro-notif-filters .dro-filter-btn').removeClass('active');
            $(this).addClass('active');
            state.type = $(this).data('notif-filter') || 'all';
            state.page = 1;
            loadNotifications();
        });

        $(document).on('click', '#dro-mark-all-read', function () {
            ajaxPost('doa_mark_all_notifications_read', 'mark_all_read').done(function (response) {
                if (response && response.success) {
                    loadNotifications();

                    if (typeof window.doaRefreshNotificationBadges === 'function') {
                        window.doaRefreshNotificationBadges();
                    }
                }
            });
        });

        $(document).on('click', '.dro-notif-centre-item', function (e) {
            if ($(e.target).closest('.dro-notif-delete-btn').length) {
                return;
            }

            var $item = $(this);
            var notificationId = parseInt($item.data('notification-id'), 10) || 0;

            if (!notificationId || !$item.hasClass('unread')) {
                return;
            }

            ajaxPost('doa_mark_notification_read', 'mark_read', {
                notification_id: notificationId
            }).done(function (response) {
                if (response && response.success) {
                    $item.removeClass('unread');
                    updateBadges((response.data && response.data.unread_count) || 0);

                    if (typeof window.doaRefreshNotificationBadges === 'function') {
                        window.doaRefreshNotificationBadges();
                    }
                }
            });
        });

        $(document).on('click', '.dro-notif-delete-btn', function (e) {
            e.preventDefault();
            e.stopPropagation();

            var notificationId = parseInt($(this).data('notification-id'), 10) || 0;
            var $item = $(this).closest('.dro-notif-centre-item');

            ajaxPost('doa_delete_notification', 'delete_notification', {
                notification_id: notificationId
            }).done(function (response) {
                if (!response || !response.success) {
                    return;
                }

                $item.fadeOut(200, function () {
                    $(this).remove();
                    updateBadges((response.data && response.data.unread_count) || 0);

                    if (!$('#dro-notif-list .dro-notif-centre-item').length) {
                        $('#dro-notif-list').html('<p class="dro-empty-state">No notifications yet.</p>');
                    }
                });
            });
        });

        $(document).on('click', '#dro-notif-pagination .page-link[data-page]', function (e) {
            e.preventDefault();
            state.page = parseInt($(this).data('page'), 10) || 1;
            loadNotifications();
        });
    }

    $(function () {
        init();
    });
}(jQuery));
