(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined') {
        return;
    }

    var POLL_INTERVAL = 30000;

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

    function renderDropdownItem(item, notifUrl) {
        var unreadClass = item.is_read ? '' : ' unread';

        return (
            '<a href="' + escapeHtml(notifUrl) + '" class="dro-notification-item dro-notify-dropdown-item' + unreadClass + '" data-notification-id="' + item.id + '">' +
                '<div class="dro-notif-icon ' + escapeHtml(item.icon_class || 'dro-notif-grey') + '"><i class="' + escapeHtml(item.icon || 'fas fa-bell') + '"></i></div>' +
                '<div class="dro-notif-content">' +
                    '<p class="dro-notif-text"><strong>' + escapeHtml(item.title) + '</strong> ' + escapeHtml(item.message) + '</p>' +
                    '<span class="dro-notif-time">' + escapeHtml(item.time_ago) + '</span>' +
                '</div>' +
            '</a>'
        );
    }

    function renderDropdownItems(notifications) {
        var $body = $('#dro-notify-dropdown .dro-notify-dropdown-body');

        if (!$body.length) {
            return;
        }

        $body.empty();

        if (!notifications || !notifications.length) {
            $body.append('<p class="dro-empty-state">No unread notifications.</p>');
            return;
        }

        var notifUrl = (doaAcademy.pageUrls && doaAcademy.pageUrls.notifications) || '#';
        var html = '';

        notifications.forEach(function (item) {
            html += renderDropdownItem(item, notifUrl);
        });

        $body.html(html);
    }

    function refreshUnreadCount() {
        if (!getNonce('unread_count')) {
            return $.Deferred().reject().promise();
        }

        return ajaxPost('doa_get_unread_notification_count', 'unread_count').done(function (response) {
            if (!response || !response.success) {
                return;
            }

            var count = (response.data && response.data.unread_count) || 0;
            updateBadges(count);
            renderDropdownItems(response.data.notifications || []);
        });
    }

    function markDropdownNotificationRead(notificationId, $item) {
        if (!notificationId || !getNonce('mark_read')) {
            return;
        }

        ajaxPost('doa_mark_notification_read', 'mark_read', {
            notification_id: notificationId
        }).done(function (response) {
            if (!response || !response.success) {
                return;
            }

            if ($item && $item.length) {
                $item.removeClass('unread');
            }

            updateBadges((response.data && response.data.unread_count) || 0);
        });
    }

    window.doaRefreshNotificationBadges = refreshUnreadCount;

    $(function () {
        if ($('body').hasClass('dro-admin-body') || $('.dro-admin-sidebar').length) {
            return;
        }

        $('#dro-notify-dropdown .dro-notify-dropdown-body').html('<p class="doa-admin-loading-note">Loading notifications...</p>');
        refreshUnreadCount();
        window.setInterval(refreshUnreadCount, POLL_INTERVAL);

        $(document).on('click', '.dro-topbar-notify', function () {
            refreshUnreadCount();
        });

        $(document).on('click', '#dro-notify-dropdown .dro-notify-dropdown-item[data-notification-id]', function () {
            var $item = $(this);
            var notificationId = parseInt($item.attr('data-notification-id'), 10) || 0;

            if (!notificationId || !$item.hasClass('unread')) {
                return;
            }

            markDropdownNotificationRead(notificationId, $item);
        });
    });
}(jQuery));
