(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined' || !$('[data-doa-admin-dashboard="1"]').length) {
        return;
    }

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

    function memberStatusBadge(member) {
        var status = member.subscription_status || member.status || 'none';
        var cls = 'dro-status-pending';
        var label = status;

        if (status === 'active' || status === 'completed') {
            cls = 'dro-status-active';
            label = 'Active';
        } else if (status === 'suspended') {
            cls = 'dro-status-suspended';
            label = 'Suspended';
        } else if (status === 'expired') {
            cls = 'dro-status-suspended';
            label = 'Expired';
        } else if (status === 'cancelled') {
            cls = 'dro-status-refunded';
            label = 'Cancelled';
        } else if (status === 'failed' || status === 'pending') {
            cls = 'dro-status-failed';
            label = 'Pending';
        }

        return '<span class="dro-status-badge ' + cls + '">' + escapeHtml(label) + '</span>';
    }

    function paymentStatusBadge(payment) {
        var status = payment.display_status || payment.status || '';
        var cls = payment.badge_class || 'dro-status-pending';
        var label = payment.status_label || status;

        return '<span class="dro-status-badge ' + escapeHtml(cls) + '">' + escapeHtml(label) + '</span>';
    }

    function updateStatCards(stats) {
        var $row = $('#dro-admin-dashboard-stats .dro-stat-card');

        if ($row.length >= 4) {
            $($row[0]).find('.dro-stat-num').text(stats.total_members || 0);
            $($row[0]).find('.dro-stat-trend').html('<i class="fas fa-arrow-up"></i> ' + (stats.new_members_month || 0) + ' this month');

            $($row[1]).find('.dro-stat-num').text(stats.active_subscriptions || 0);
            $($row[1]).find('.dro-stat-trend').html('<i class="fas fa-arrow-up"></i> ' + (stats.retention_rate || 0) + '% retention');

            $($row[2]).find('.dro-stat-num').html(stats.revenue_month_label || '0');
            $($row[3]).find('.dro-stat-num').text(stats.total_videos || 0);
        }

        $('[data-doa-stat-value="new_members"]').text(stats.new_members_month || 0);
        $('[data-doa-stat-value="retention"]').text((stats.retention_rate || 0) + '%');
    }

    function renderRecentMembers(members) {
        var $tbody = $('#dro-admin-recent-members');
        $tbody.empty();

        (members || []).forEach(function (member) {
            $tbody.append(
                '<tr>' +
                    '<td><strong>' + escapeHtml(member.full_name) + '</strong><br><small>' + escapeHtml(member.email) + '</small></td>' +
                    '<td>' + memberStatusBadge(member) + '</td>' +
                    '<td>' + escapeHtml(member.joined_label) + '</td>' +
                '</tr>'
            );
        });
    }

    function renderRecentPayments(payments) {
        var $tbody = $('#dro-admin-recent-payments');
        $tbody.empty();

        (payments || []).forEach(function (payment) {
            $tbody.append(
                '<tr>' +
                    '<td><strong>' + escapeHtml(payment.member_name) + '</strong></td>' +
                    '<td>' + escapeHtml(payment.price_label) + '</td>' +
                    '<td>' + paymentStatusBadge(payment) + '</td>' +
                    '<td>' + escapeHtml(payment.date_label) + '</td>' +
                '</tr>'
            );
        });
    }

    function updateQuickActions(pageUrls, stats) {
        var urls = pageUrls || doaAcademy.pageUrls || {};

        $('.dro-admin-quick-row a').each(function () {
            var href = $(this).attr('href') || '';

            if (href.indexOf('admin-upload-video') !== -1) {
                $(this).attr('href', urls.admin_upload_video || href);
            } else if (href.indexOf('admin-video-library') !== -1) {
                $(this).attr('href', urls.admin_video_library || href);
            } else if (href.indexOf('admin-videos') !== -1) {
                $(this).attr('href', urls.admin_videos || href);
            } else if (href.indexOf('admin-comments') !== -1) {
                $(this).attr('href', urls.admin_comments || href);
                if (stats && stats.pending_comments > 0) {
                    $(this).find('span').last().text(stats.pending_comments + ' comments need review');
                }
            } else if (href.indexOf('admin-members') !== -1) {
                $(this).attr('href', urls.admin_members || href);
            } else if (href.indexOf('admin-subscriptions') !== -1 || $(this).is('[data-doa-quick="subscriptions"]')) {
                $(this).attr('href', urls.admin_subscriptions || href);
            } else if (href.indexOf('admin-notifications') !== -1) {
                $(this).attr('href', urls.admin_notifications || href);
            }
        });

        $('.dro-admin-panel .dro-admin-link[href*="admin-members"]').attr('href', urls.admin_members || '#');
        $('.dro-admin-panel .dro-admin-link[href*="admin-subscriptions"]').attr('href', urls.admin_subscriptions || '#');
    }

    function renderAnalytics(analytics) {
        if (!analytics) {
            return;
        }

        var revenue = analytics.revenue || {};
        var members = analytics.new_members || {};
        var subs = analytics.subscriptions || {};

        $('[data-doa-analytics="revenue-this"]').text(revenue.this_month_label || '—');
        $('[data-doa-analytics="revenue-last"]').text('Last month: ' + (revenue.last_month_label || '—') + ' (' + (revenue.change_percent || 0) + '%)');
        $('[data-doa-analytics="members-this"]').text((members.this_month || 0) + ' new members');
        $('[data-doa-analytics="members-last"]').text('Last month: ' + (members.last_month || 0) + ' (' + (members.change_percent || 0) + '%)');
        $('[data-doa-analytics="subs-active"]').text((subs.active || 0) + ' active');
        $('[data-doa-analytics="subs-expired"]').text((subs.expired || 0) + ' expired');

        var $watched = $('#dro-admin-top-watched').empty();
        (analytics.top_watched || []).forEach(function (video) {
            $watched.append('<li><strong>' + escapeHtml(video.title) + '</strong><span>' + (video.metric || 0) + ' views</span></li>');
        });

        var $commented = $('#dro-admin-top-commented').empty();
        (analytics.top_commented || []).forEach(function (video) {
            $commented.append('<li><strong>' + escapeHtml(video.title) + '</strong><span>' + (video.metric || 0) + ' comments</span></li>');
        });
    }

    function loadDashboard() {
        $('#dro-admin-recent-members, #dro-admin-recent-payments').empty();
        $('.dro-stat-num').text('—');

        ajaxPost('doa_admin_get_dashboard', 'admin_dashboard', {}).done(function (response) {
            if (!response || !response.success) {
                return;
            }

            var data = response.data || {};
            updateStatCards(data.stats || {});
            renderRecentMembers(data.recent_members || []);
            renderRecentPayments(data.recent_payments || []);
            updateQuickActions(data.page_urls, data.stats);
        });

        ajaxPost('doa_admin_get_analytics', 'admin_analytics', {}).done(function (response) {
            if (!response || !response.success) {
                return;
            }

            renderAnalytics((response.data || {}).analytics);
        });
    }

    $(function () {
        loadDashboard();
    });
}(jQuery));
