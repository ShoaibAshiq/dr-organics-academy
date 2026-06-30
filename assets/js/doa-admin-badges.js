(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined') {
        return;
    }

    function getNonce(key) {
        return doaAcademy.nonces && doaAcademy.nonces[key] ? doaAcademy.nonces[key] : '';
    }

    function isAdminPage() {
        return $('[data-doa-admin-page="1"]').length > 0 ||
            $('.dro-admin-sidebar').length > 0 ||
            (doaAcademy.pageKey && doaAcademy.pageKey.indexOf('admin_') === 0);
    }

    function escapeHtml(text) {
        return $('<span>').text(text || '').html();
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

    function updateTopbarBadge(count) {
        var $badge = $('.dro-topbar-notify-badge');
        var $count = $('.dro-notify-dropdown-count');

        if (count > 0) {
            if ($badge.length) {
                $badge.text(count).show();
            }
            if ($count.length) {
                $count.text(count + ' new').show();
            }
        } else {
            if ($badge.length) {
                $badge.text('').hide();
            }
            if ($count.length) {
                $count.text('').hide();
            }
        }
    }

    function clearDemoAdminContent() {
        $('#dro-admin-videos-list, #dro-admin-members-list, #dro-admin-comments-list, #dro-admin-subscriptions-list, #dro-admin-recent-members, #dro-admin-recent-payments').empty();
        $('#dro-library-grid').html('<div class="col-12 doa-content-loading"><p class="doa-admin-loading-note">Loading videos...</p></div>');
        $('.dro-stat-num').text('—');
        $('.dro-stat-trend').html('&nbsp;');
        $('#dro-admin-notify-dropdown .dro-notify-dropdown-body').html('<p class="doa-admin-loading-note">Loading alerts...</p>');
        $('.dro-topbar-notify-badge, .dro-notify-dropdown-count').text('').hide();
        $('.dro-sidebar-count').hide();
    }

    var SEEN_KEY = 'doa_admin_seen_alert_ids';

    function getSeenAlerts() {
        try {
            return JSON.parse(localStorage.getItem(SEEN_KEY) || '[]');
        } catch (e) {
            return [];
        }
    }

    function markAlertSeen(alertId) {
        if (!alertId) {
            return;
        }

        try {
            var seen = getSeenAlerts();

            if (seen.indexOf(alertId) === -1) {
                seen.push(alertId);
                localStorage.setItem(SEEN_KEY, JSON.stringify(seen));
            }
        } catch (e) {
            // localStorage not available.
        }
    }

    function isAlertSeen(alertId) {
        return alertId && getSeenAlerts().indexOf(alertId) !== -1;
    }

    function countUnreadAlerts(alerts) {
        var newCount = 0;

        (alerts || []).forEach(function (alert) {
            if (alert.unread && !isAlertSeen(alert.id)) {
                newCount++;
            }
        });

        return newCount;
    }

    function renderAlertItem(alert) {
        var alertId = alert.id || '';
        var unreadClass = (alert.unread && !isAlertSeen(alertId)) ? ' unread' : '';

        return (
            '<a href="' + escapeHtml(alert.url || '#') + '" class="dro-notification-item' + unreadClass + '" data-alert-id="' + escapeHtml(alertId) + '">' +
                '<div class="dro-notif-icon ' + escapeHtml(alert.icon_class || 'dro-notif-grey') + '"><i class="' + escapeHtml(alert.icon || 'fas fa-bell') + '"></i></div>' +
                '<div class="dro-notif-content">' +
                    '<p class="dro-notif-text">' + (alert.text || '') + '</p>' +
                    '<span class="dro-notif-time">' + escapeHtml(alert.time || '') + '</span>' +
                '</div>' +
            '</a>'
        );
    }

    function syncAlertBadgeCounts($body) {
        var remaining = $body.find('.dro-notification-item.unread').length;
        updateTopbarBadge(remaining);
    }

    function renderAdminAlerts(data) {
        var $body = $('#dro-admin-notify-dropdown .dro-notify-dropdown-body');
        var alerts = data.alerts || [];
        var urls = data.page_urls || doaAcademy.pageUrls || {};
        var html = '';

        if (!$body.length) {
            return;
        }

        alerts.forEach(function (alert) {
            html += renderAlertItem(alert);
        });

        if (!html) {
            html = '<p class="doa-admin-loading-note">No alerts right now.</p>';
        }

        $body.html(html);
        updateTopbarBadge(countUnreadAlerts(alerts));

        if (urls.admin_notifications) {
            $('#dro-admin-notify-dropdown .dro-notify-dropdown-foot a').attr('href', urls.admin_notifications);
        }
    }

    function handleAlertClick(e) {
        var $item = $(this);
        var alertId = $item.attr('data-alert-id') || '';

        if (!alertId || !$item.hasClass('unread')) {
            return;
        }

        markAlertSeen(alertId);
        $item.removeClass('unread');
        syncAlertBadgeCounts($item.closest('.dro-notify-dropdown-body'));
    }

    function refreshPendingCount() {
        if (!getNonce('admin_pending_comments')) {
            return;
        }

        $.ajax({
            url: doaAcademy.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'doa_admin_pending_comment_count',
                nonce: getNonce('admin_pending_comments')
            }
        }).done(function (response) {
            if (!response || !response.success) {
                return;
            }

            updatePendingBadges((response.data && response.data.pending_count) || 0);
        });
    }

    function loadAdminAlerts() {
        if (!getNonce('admin_alerts')) {
            $('#dro-admin-notify-dropdown .dro-notify-dropdown-body').html('<p class="doa-admin-loading-note">No alerts right now.</p>');
            refreshPendingCount();
            return;
        }

        $.ajax({
            url: doaAcademy.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'doa_admin_get_alerts',
                nonce: getNonce('admin_alerts')
            }
        }).done(function (response) {
            if (!response || !response.success) {
                $('#dro-admin-notify-dropdown .dro-notify-dropdown-body').html('<p class="doa-admin-loading-note">Could not load alerts.</p>');
                refreshPendingCount();
                return;
            }

            renderAdminAlerts(response.data || {});
            refreshPendingCount();
        }).fail(function () {
            $('#dro-admin-notify-dropdown .dro-notify-dropdown-body').html('<p class="doa-admin-loading-note">Could not load alerts.</p>');
            refreshPendingCount();
        });
    }

    $(function () {
        if (!isAdminPage()) {
            return;
        }

        clearDemoAdminContent();

        $(document).on('click', '#dro-admin-notify-dropdown .dro-notification-item[data-alert-id]', handleAlertClick);

        loadAdminAlerts();
    });
}(jQuery));
