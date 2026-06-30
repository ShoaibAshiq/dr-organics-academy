(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined') {
        return;
    }

    function getNonce(key) {
        return doaAcademy.nonces && doaAcademy.nonces[key] ? doaAcademy.nonces[key] : '';
    }

    function ajaxPost(action, nonceKey, data) {
        var payload = data || {};

        payload.action = action;
        payload.nonce = getNonce(nonceKey || 'dashboard');

        return $.ajax({
            url: doaAcademy.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            data: payload
        });
    }

    function catClass(color) {
        return 'dro-cat-' + (color || 'green');
    }

    function applyAvatar($targets, avatarUrl, initials) {
        $targets.each(function () {
            var $avatar = $(this);

            if (avatarUrl) {
                $avatar.addClass('has-photo').html(
                    '<img class="dro-avatar-img" src="' + avatarUrl + '" alt="">'
                );
                return;
            }

            $avatar.removeClass('has-photo').text(initials || 'DO');
        });
    }

    function renderDashboard(data) {
        var member = data.member || {};
        var stats = data.stats || {};
        var subscription = data.subscription || {};
        var urls = data.urls || {};

        $('.dro-page-sub').first().text(data.welcome || '');
        $('.dro-topbar-name').text(member.full_name || '');
        applyAvatar($('.dro-topbar-avatar'), member.avatar, member.initials);

        var $cards = $('.dro-stats-row .dro-stat-card');
        if ($cards.length >= 4) {
            $cards.eq(0).find('.dro-stat-num').text(stats.videos_watched || 0);
            $cards.eq(0).find('.dro-stat-lbl').text('Videos Watched');
            $cards.eq(0).find('.dro-stat-trend').html('<i class="fas fa-play-circle"></i> Personal progress');

            $cards.eq(1).find('.dro-stat-num').text(stats.member_since || '—');
            $cards.eq(1).find('.dro-stat-lbl').text('Member Since');
            $cards.eq(1).find('.dro-stat-trend').html('<i class="far fa-calendar-alt"></i> ' + (stats.member_since_label || ''));

            $cards.eq(2).find('.dro-stat-num').text(stats.comments_count || 0);
            $cards.eq(2).find('.dro-stat-lbl').text('My Comments');
            $cards.eq(2).find('.dro-stat-trend').text('Across your activity');

            $cards.eq(3).find('.dro-sub-stat-value').text(stats.subscription_status || '—');
            $cards.eq(3).find('.dro-sub-stat-trend').html(
                subscription.is_active
                    ? '<i class="fas fa-shield-alt"></i> ' + (subscription.plan_name || '')
                    : '<i class="fas fa-exclamation-circle"></i> ' + (subscription.billing_text || '')
            );
        }

        renderRecentVideos(data.recent_videos || [], urls.video_library);
        renderDashboardNotifications(data.notifications || [], urls.notifications);
        renderSubscriptionCard(subscription, urls);
        updateNotificationBadges(data.unread_count || 0);
    }

    function renderRecentVideos(videos, libraryUrl) {
        var $panel = $('.dro-recent-videos-panel').first();

        if (!$panel.length) {
            return;
        }

        $panel.empty();

        if (!videos.length) {
            $panel.html('<p class="dro-empty-state">No videos available yet.</p>');
            return;
        }

        var html = '';

        videos.forEach(function (video) {
            var thumb = video.thumbnail || 'https://via.placeholder.com/320x180?text=Video';
            html += '<a href="' + video.url + '" class="dro-video-row-card">' +
                '<div class="dro-video-row-thumb">' +
                    '<img src="' + thumb + '" alt="' + $('<div>').text(video.title).html() + '">' +
                    '<span class="dro-video-play-btn"><i class="fas fa-play"></i></span>' +
                    '<span class="dro-video-duration">' + (video.duration || '') + '</span>' +
                '</div>' +
                '<div class="dro-video-row-body">' +
                    '<span class="dro-video-cat ' + catClass(video.category.color) + '">' + video.category.name + '</span>' +
                    '<h4 class="dro-video-row-title">' + $('<div>').text(video.title).html() + '</h4>' +
                    '<p class="dro-video-row-desc">' + $('<div>').text(video.description).html() + '</p>' +
                    '<div class="dro-video-row-meta">' +
                        '<span><i class="far fa-clock"></i> ' + (video.duration || '') + '</span>' +
                        '<span><i class="far fa-calendar-alt"></i> ' + (video.time_ago || '') + '</span>' +
                    '</div>' +
                '</div>' +
            '</a>';
        });

        $panel.html(html);

        if (libraryUrl) {
            $('.dro-section-head .dro-section-link').attr('href', libraryUrl);
        }
    }

    function renderDashboardNotifications(notifications, notificationsUrl) {
        var $panel = $('.dro-bottom-row .col-lg-7 .dro-panel').first();

        if (!$panel.length) {
            return;
        }

        $panel.find('.dro-notification-item').remove();

        if (!notifications.length) {
            $panel.append('<p class="dro-empty-state">No unread notifications.</p>');
        } else {
            notifications.forEach(function (item) {
                var unreadClass = item.is_read ? '' : ' unread';

                $panel.append(
                    '<div class="dro-notification-item dro-notif-centre-item' + unreadClass + '" data-notification-id="' + item.id + '">' +
                        '<div class="dro-notif-icon ' + (item.icon_class || 'dro-notif-green') + '"><i class="' + (item.icon || 'fas fa-bell') + '"></i></div>' +
                        '<div class="dro-notif-content">' +
                            '<p class="dro-notif-text"><strong>' + $('<div>').text(item.title).html() + '</strong> ' + $('<div>').text(item.message).html() + '</p>' +
                            '<span class="dro-notif-time">' + (item.time_ago || '') + '</span>' +
                        '</div>' +
                    '</div>'
                );
            });
        }

        if (!$panel.find('.dro-panel-foot').length) {
            $panel.append(
                '<div class="dro-panel-foot" style="padding:16px 20px;border-top:1px solid #eee;">' +
                    '<a href="' + notificationsUrl + '" class="dro-section-link">View All &rarr;</a>' +
                '</div>'
            );
        } else {
            $panel.find('.dro-panel-foot a').attr('href', notificationsUrl);
        }

        renderTopbarNotifications(notifications, notificationsUrl);
    }

    function renderTopbarNotifications(notifications, notificationsUrl) {
        var $body = $('#dro-notify-dropdown .dro-notify-dropdown-body');

        if (!$body.length) {
            return;
        }

        $body.empty();

        notifications.forEach(function (item) {
            var unreadClass = item.is_read ? '' : ' unread';
            var notifUrl = notificationsUrl || '#';

            $body.append(
                '<a href="' + notifUrl + '" class="dro-notification-item dro-notify-dropdown-item' + unreadClass + '" data-notification-id="' + item.id + '">' +
                    '<div class="dro-notif-icon ' + (item.icon_class || 'dro-notif-grey') + '"><i class="' + (item.icon || 'fas fa-bell') + '"></i></div>' +
                    '<div class="dro-notif-content">' +
                        '<p class="dro-notif-text"><strong>' + $('<div>').text(item.title).html() + '</strong> ' + $('<div>').text(item.message).html() + '</p>' +
                        '<span class="dro-notif-time">' + (item.time_ago || '') + '</span>' +
                    '</div>' +
                '</a>'
            );
        });

        $('#dro-notify-dropdown .dro-notify-dropdown-foot a').attr('href', notificationsUrl);
    }

    function updateNotificationBadges(count) {
        var $badges = $('.dro-topbar-notify-badge, .dro-sidebar-nav a[href*="notifications"] .dro-sidebar-count, .dro-sidebar-nav a[href*="academy-notifications"] .dro-sidebar-count');

        if (count > 0) {
            $badges.text(count).show();
            $('.dro-notify-dropdown-count').text(count + ' new').show();
        } else {
            $badges.text('').hide();
            $('.dro-notify-dropdown-count').text('').hide();
        }
    }

    function renderSubscriptionCard(subscription, urls) {
        var $card = $('#dro-dash-sub-card');

        if (!$card.length || !subscription) {
            return;
        }

        $card.find('.dro-sub-card-plan').text(subscription.plan_name || '');
        $card.find('.dro-sub-card-price').html(
            (subscription.currency_symbol || '£') + subscription.price + '<small>/month</small>'
        );

        var $badge = $card.find('.dro-dash-sub-badge');
        $badge.text(subscription.status_label || '');
        $badge.removeClass('dro-active-badge dro-status-badge dro-status-suspended');
        $badge.addClass(subscription.badge_class || '');

        $card.find('.dro-dash-sub-billing').html(
            '<i class="far fa-calendar-alt"></i> ' + (subscription.billing_text || '')
        );

        var $cta = $card.find('.dro-dash-sub-cta');

        if (subscription.show_renew) {
            $cta.attr('href', urls.subscription || doaAcademy.pageUrls.subscription)
                .html('<i class="fas fa-redo mr-2"></i> Renew Now');
        } else {
            $cta.attr('href', urls.subscription_manage || doaAcademy.pageUrls.subscription_manage)
                .html('<i class="fas fa-cog mr-2"></i> Manage Subscription');
        }
    }

    function renderMemberHeader(data) {
        var member = data.member || {};
        var urls = data.urls || {};

        $('.dro-topbar-name').text(member.full_name || '');
        applyAvatar($('.dro-topbar-avatar'), member.avatar, member.initials);

        if (data.notifications) {
            renderTopbarNotifications(data.notifications, urls.notifications || doaAcademy.pageUrls.notifications);
        }

        updateNotificationBadges(data.unread_count || 0);
    }

    function loadMemberHeader() {
        if ($('.dro-admin-sidebar').length || !getNonce('member_header')) {
            return;
        }

        ajaxPost('doa_get_member_header', 'member_header').done(function (response) {
            if (!response || !response.success || !response.data) {
                return;
            }

            renderMemberHeader(response.data);
        });
    }

    function loadDashboard() {
        if (!$('[data-doa-dashboard="1"]').length) {
            return;
        }

        $('.dro-recent-videos-panel').first().html('<p class="doa-admin-loading-note">Loading videos...</p>');

        ajaxPost('doa_get_dashboard', 'dashboard').done(function (response) {
            if (!response.success || !response.data) {
                return;
            }

            renderDashboard(response.data);
        });
    }

    function renderProfile(data) {
        var member = data.member || {};
        var stats = data.stats || {};
        var subscription = data.subscription || {};

        $('#dro-profile-display-name').text(member.full_name || '');
        $('#dro-profile-fullname').val(member.full_name || '');
        $('#dro-profile-email').val(member.email || '');
        $('#dro-profile-phone').val(member.phone || '');
        $('.dro-profile-email').text(member.email || '');
        $('.dro-profile-since').html('<i class="far fa-calendar-alt"></i> ' + (stats.member_since_label || ''));
        $('.dro-profile-plan').html(
            (subscription.plan_name || '') + ' — <strong>' +
            (subscription.currency_symbol || '£') + (subscription.price || '') + '/month</strong>'
        );
        $('.dro-profile-next-bill').html(
            'Next billing: <strong>' + (subscription.end_date || '—') + '</strong>'
        );

        var $badge = $('.dro-profile-card .dro-active-badge').first();
        $badge.text(subscription.status_label || stats.member_status || '');

        var $profileLg = $('#dro-profile-avatar-lg');
        if ($profileLg.length) {
            if (member.avatar) {
                $profileLg.addClass('has-photo');
                if (!$profileLg.find('.dro-avatar-img').length) {
                    $profileLg.append('<img class="dro-avatar-img" alt="Profile photo">');
                }
                $profileLg.find('.dro-avatar-img').attr('src', member.avatar).show();
                $profileLg.find('.dro-avatar-initials').hide();
                $('#dro-profile-photo-remove').removeAttr('hidden');
            } else {
                $profileLg.removeClass('has-photo');
                $profileLg.find('.dro-avatar-img').remove();
                $profileLg.find('.dro-avatar-initials').text(member.initials || 'DO').show();
                $('#dro-profile-photo-remove').attr('hidden', 'hidden');
            }
        }

        applyAvatar($('.dro-topbar-avatar'), member.avatar, member.initials);
        $('.dro-topbar-name').text(member.full_name || '');

        var $statsList = $('.dro-profile-stats-list');
        if ($statsList.length) {
            $statsList.find('li').eq(0).find('strong').text(stats.videos_watched || 0);
            $statsList.find('li').eq(1).find('strong').text(stats.comments_count || 0);
            $statsList.find('li').eq(2).find('strong').text(stats.member_status || '');
            $statsList.find('li').eq(3).find('strong').text(stats.subscription_plan || '');
        }
    }

    function loadProfile() {
        if (!$('[data-doa-profile="1"]').length) {
            return;
        }

        ajaxPost('doa_get_profile', 'profile').done(function (response) {
            if (!response.success || !response.data) {
                return;
            }

            renderProfile(response.data);
        });
    }

    function showProfileError(message) {
        var $error = $('#dro-profile-error');
        $error.find('span').text(message || 'Unable to save profile.');
        $error.fadeIn(300);
        $('#dro-profile-success').hide();
    }

    function bindProfileForm() {
        var $form = $('#dro-profile-form');

        if (!$form.length) {
            return;
        }

        $(document).off('submit', '#dro-profile-form');
        $form.off('submit').on('submit.doaMember', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            var formData = new FormData(this);
            formData.append('action', 'doa_update_profile');
            formData.append('nonce', getNonce('update_profile'));

            if ($('#dro-profile-photo-remove').is(':hidden') === false && !$('#dro-profile-photo-input').val()) {
                // Keep current avatar unless explicitly removed via button handler.
            }

            var $btn = $form.find('button[type="submit"]').first();
            $btn.prop('disabled', true);

            $.ajax({
                url: doaAcademy.ajaxUrl,
                method: 'POST',
                dataType: 'json',
                data: formData,
                processData: false,
                contentType: false
            }).done(function (response) {
                if (!response.success) {
                    showProfileError(response.data && response.data.message ? response.data.message : 'Unable to save profile.');
                    return;
                }

                $('#dro-profile-error').hide();
                $('#dro-profile-success').find('span').text(response.data.message || 'Profile updated successfully.');
                $('#dro-profile-success').fadeIn(300);

                if (response.data.profile) {
                    renderProfile(response.data.profile);
                }

                $form.find('#dro-profile-password, #dro-profile-current-password, #dro-profile-confirm-password').val('');
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                showProfileError(response.data && response.data.message ? response.data.message : 'Unable to save profile.');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        $(document).off('click.doaMember', '#dro-profile-photo-remove').on('click.doaMember', '#dro-profile-photo-remove', function () {
            var formData = new FormData();
            formData.append('action', 'doa_update_profile');
            formData.append('nonce', getNonce('update_profile'));
            formData.append('fullname', $('#dro-profile-fullname').val());
            formData.append('phone', $('#dro-profile-phone').val());
            formData.append('remove_photo', '1');

            $.ajax({
                url: doaAcademy.ajaxUrl,
                method: 'POST',
                dataType: 'json',
                data: formData,
                processData: false,
                contentType: false
            }).done(function (response) {
                if (response.success && response.data.profile) {
                    renderProfile(response.data.profile);
                }
            });
        });
    }

    $(function () {
        loadMemberHeader();
        loadDashboard();
        loadProfile();
        bindProfileForm();
    });
}(jQuery));
