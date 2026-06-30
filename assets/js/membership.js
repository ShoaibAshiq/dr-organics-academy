/* Dr Organics Academy - Membership Scripts */

(function ($) {
    'use strict';

    /* ============================================
       GLOBAL HELPERS
       ============================================ */

    window.dro = window.dro || {};

    var DRO_SUB_KEY = 'dro_test_subscription';
    var DRO_AVATAR_KEY = 'dro_profile_avatar';
    var DRO_ADMIN_AVATAR_KEY = 'dro_admin_profile_avatar';
    var DRO_ADMIN_PROFILE_KEY = 'dro_admin_profile';
    var DRO_AVATAR_MAX = 2 * 1024 * 1024;

    /* ============================================
       TEST TOGGLE — Subscription active / expired
       (Testing only)
       ============================================ */

    var droExpiredBannerHtml =
        '<div class="dro-expired-banner" id="dro-expired-banner">' +
            '<i class="fas fa-exclamation-triangle"></i>' +
            '<div class="dro-expired-banner-text">' +
                '<strong>Your subscription has expired</strong>' +
                '<p>Your current subscription is no longer active. Please reactivate to regain full access to all Academy videos and content.</p>' +
            '</div>' +
            '<a href="subscription.html" class="main-btn primary-btn">' +
                '<i class="fas fa-redo mr-2"></i> Reactivate Subscription' +
            '</a>' +
        '</div>';

    function droIsSubActive() {
        return localStorage.getItem(DRO_SUB_KEY) !== 'expired';
    }

    function droInjectTestToggle() {
        if (!$('.dro-dash-topbar').length || $('.dro-admin-sidebar').length) {
            return;
        }
        if ($('#dro-test-toggle-wrap').length) {
            return;
        }

        var toggleHtml =
            '<div class="dro-test-toggle-wrap" id="dro-test-toggle-wrap">' +
                '<span class="dro-test-toggle-label">Test Sub</span>' +
                '<span class="dro-test-toggle-status dro-status-on" id="dro-test-toggle-status">Active</span>' +
                '<label class="dro-test-switch" title="Toggle subscription for testing">' +
                    '<input type="checkbox" id="dro-sub-test-toggle" checked>' +
                    '<span class="dro-test-slider"></span>' +
                '</label>' +
            '</div>';

        $('.dro-topbar-actions').prepend(toggleHtml);
    }

    function droIsAdminPage() {
        return $('.dro-admin-sidebar').length > 0;
    }

    function droInjectExpiredBanner() {
        if (droIsAdminPage()) {
            return;
        }
        if (!$('.dro-dashboard-main').length || $('#dro-expired-banner').length) {
            return;
        }
        $('.dro-dashboard-main').prepend(droExpiredBannerHtml);
    }

    function droMarkLockableGroups() {
        $('#dro-library-grid').addClass('dro-lockable-group');
        $('.dro-video-player-wrap').addClass('dro-lockable-group');
    }

    function droUpdateSubUI(isActive) {
        var $status = $('#dro-test-toggle-status');
        var $toggle = $('#dro-sub-test-toggle');

        if (isActive) {
            $('body').removeClass('dro-sub-expired');
            $status.text('Active').removeClass('dro-status-off').addClass('dro-status-on');
            $toggle.prop('checked', true);

            $('.dro-sub-stat-value').text('Active');
            $('.dro-sub-stat-trend').html('<i class="fas fa-shield-alt"></i> Academy Monthly');
            $('.dro-sub-stat-icon').removeClass('fa-times-circle').addClass('fa-check-circle');
            $('.dro-dash-sub-badge').text('Active')
                .removeClass('dro-status-suspended')
                .addClass('dro-active-badge');
            $('.dro-dash-sub-billing').html(
                '<i class="far fa-calendar-alt"></i> Next billing date: <strong>14 July 2026</strong>'
            );
            $('.dro-dash-sub-cta').html('<i class="fas fa-cog mr-2"></i> Manage Subscription')
                .attr('href', 'subscription-manage.html');
            $('.dro-profile-card .dro-active-badge').text('Active Member');

            /* subscription-manage.html */
            $('.dro-sub-manage-badge').text('Active')
                .removeClass('dro-status-badge dro-status-suspended dro-status-pending')
                .addClass('dro-active-badge');
            $('.dro-sub-manage-billing').html('<i class="far fa-calendar-alt"></i> Next billing: <strong>14 July 2026</strong>');
            $('.dro-sub-manage-note').text('Your access continues until the end of your current billing period if you cancel.');
            $('#dro-cancel-sub-btn').show().prop('disabled', false)
                .html('<i class="fas fa-times-circle mr-2"></i> Cancel Membership');
            $('#dro-reactivate-sub-btn').hide();
        } else {
            $('body').addClass('dro-sub-expired');
            $status.text('Expired').removeClass('dro-status-on').addClass('dro-status-off');
            $toggle.prop('checked', false);

            $('.dro-sub-stat-value').text('Expired');
            $('.dro-sub-stat-trend').html('<i class="fas fa-times-circle"></i> Subscription ended');
            $('.dro-sub-stat-icon').removeClass('fa-check-circle').addClass('fa-times-circle');
            $('.dro-dash-sub-badge').text('Expired')
                .removeClass('dro-active-badge');
            $('.dro-dash-sub-billing').html(
                '<i class="far fa-calendar-alt"></i> Ended on: <strong>1 June 2026</strong>'
            );
            $('.dro-dash-sub-cta').html('<i class="fas fa-redo mr-2"></i> Reactivate Subscription')
                .attr('href', 'subscription.html');
            $('.dro-profile-card .dro-active-badge').text('Expired');

            /* subscription-manage.html */
            $('.dro-sub-manage-badge').text('Expired')
                .removeClass('dro-active-badge dro-status-pending')
                .addClass('dro-status-badge dro-status-suspended');
            $('.dro-sub-manage-billing').html('<i class="far fa-calendar-alt"></i> Ended on: <strong>1 June 2026</strong>');
            $('.dro-sub-manage-note').text('Your subscription is no longer active. Reactivate to restore full access to Academy content.');
            $('#dro-cancel-sub-btn').hide();
            $('#dro-reactivate-sub-btn').show();
        }
    }

    function droApplySubState(isActive) {
        localStorage.setItem(DRO_SUB_KEY, isActive ? 'active' : 'expired');
        droUpdateSubUI(isActive);
    }

    function droInitTestToggle() {
        if (droIsAdminPage()) {
            $('body').removeClass('dro-sub-expired');
            $('#dro-expired-banner').remove();
            return;
        }

        droInjectTestToggle();
        droInjectExpiredBanner();
        droMarkLockableGroups();

        var isActive = droIsSubActive();
        droUpdateSubUI(isActive);
    }

    $(document).on('change', '#dro-sub-test-toggle', function () {
        droApplySubState($(this).is(':checked'));
    });

    $(function () {
        droInitTestToggle();
        if (droIsAdminPage()) {
            droLoadAdminProfile();
            droInitAdminCategories();
        } else if (typeof doaAcademy === 'undefined') {
            droLoadProfileAvatar();
        }
    });

    /* Show the .dro-login-error alert with an optional custom message */
    dro.showLoginError = function (message) {
        var $err = $('.dro-login-error');
        if (message) $err.find('span').text(message);
        $err.fadeIn(300);
    };

    /* Hide the error alert */
    dro.hideLoginError = function () {
        $('.dro-login-error').fadeOut(200);
    };

    /* ============================================
       LOGIN PAGE  —  login.html
       ============================================ */

    /* Auto-hide error as soon as the user starts typing again */
    $(document).on('input', '.dro-login-form .dro-form-input', function () {
        dro.hideLoginError();
    });

    /*
     * Stage 2 (WordPress):
     * Replace the form's default submit with an AJAX call to wp-admin/admin-ajax.php
     * and call dro.showLoginError() on failure.
     */


    /* ============================================
       REGISTER PAGE  —  register.html
       ============================================ */

    /* Show register error */
    dro.showRegisterError = function (message) {
        var $err = $('.dro-register-error');
        if (message) $err.find('span').text(message);
        $err.fadeIn(300);
        $('.dro-register-success').hide();
    };

    /* Show register success */
    dro.showRegisterSuccess = function (message) {
        var $ok = $('.dro-register-success');
        if (message) $ok.find('span').text(message);
        $ok.fadeIn(300);
        $('.dro-register-error').hide();
    };

    /* Client-side: confirm password must match */
    $(document).on('submit', '.dro-register-form', function (e) {
        var pass    = $(this).find('[name="password"]').val();
        var confirm = $(this).find('[name="confirm_password"]').val();

        if (pass !== confirm) {
            e.preventDefault();
            dro.showRegisterError('Passwords do not match. Please try again.');
            return false;
        }

        var terms = $(this).find('[name="terms"]').is(':checked');
        if (!terms) {
            e.preventDefault();
            dro.showRegisterError('Please agree to the Terms & Conditions to continue.');
            return false;
        }
    });

    /* Hide alerts when user edits any field */
    $(document).on('input change', '.dro-register-form .dro-form-input, .dro-terms-check', function () {
        $('.dro-register-error, .dro-register-success').fadeOut(200);
    });

    /*
     * Stage 2 (WordPress):
     * Replace form submit with AJAX call to wp-admin/admin-ajax.php
     * Use dro.showRegisterError() / dro.showRegisterSuccess() for feedback.
     */


    /* ============================================
       FORGOT PASSWORD PAGE  —  forgot-password.html
       ============================================ */

    $('#dro-fp-form').on('submit', function (e) {
        e.preventDefault();

        var email = $.trim($('#dro-fp-email-input').val());

        /* Basic email validation */
        if (!email || !/\S+@\S+\.\S+/.test(email)) {
            $('.dro-fp-error').fadeIn(300);
            return false;
        }

        /* Hide error if previously shown */
        $('.dro-fp-error').hide();

        /* Inject the entered email into Screen 2 display */
        $('#dro-sent-email').text(email);

        /* Swap screens */
        $('#dro-screen-email').fadeOut(250, function () {
            $('#dro-screen-sent').fadeIn(300);
        });
    });

    /* Hide error when user starts typing */
    $(document).on('input', '#dro-fp-email-input', function () {
        $('.dro-fp-error').fadeOut(200);
    });

    /* Resend link — go back to Screen 1 */
    $(document).on('click', '#dro-resend-link', function (e) {
        e.preventDefault();
        $('#dro-screen-sent').fadeOut(250, function () {
            $('#dro-fp-email-input').val('');
            $('#dro-screen-email').fadeIn(300);
        });
    });


    /* ============================================
       RESET PASSWORD PAGE  —  reset-password.html
       ============================================ */

    /* Password strength indicator */
    $(document).on('input', '#dro-new-password', function () {
        var len   = $(this).val().length;
        var $bar  = $('#dro-strength-bar');
        var $lbl  = $('#dro-strength-label');

        $bar.removeClass('dro-weak dro-fair dro-strong');
        $lbl.removeClass('dro-weak dro-fair dro-strong');

        if (len === 0) {
            $lbl.text('');
            return;
        }

        if (len < 6) {
            $bar.addClass('dro-weak');
            $lbl.addClass('dro-weak').text('Weak');
        } else if (len < 10) {
            $bar.addClass('dro-fair');
            $lbl.addClass('dro-fair').text('Fair');
        } else {
            $bar.addClass('dro-strong');
            $lbl.addClass('dro-strong').text('Strong');
        }
    });

    /* Reset form submit — validate + show success then redirect */
    $(document).on('submit', '#dro-reset-form', function (e) {
        e.preventDefault();

        var pass    = $('#dro-new-password').val();
        var confirm = $('#dro-confirm-password').val();

        if (pass !== confirm) {
            $('.dro-fp-error').fadeIn(300);
            return false;
        }

        if (pass.length < 8) {
            $('.dro-fp-error').find('span').text('Password must be at least 8 characters.');
            $('.dro-fp-error').fadeIn(300);
            return false;
        }

        $('.dro-fp-error').hide();
        $('.dro-reset-success').fadeIn(300);

        /* Stage 2: replace this redirect with real post-reset logic */
        setTimeout(function () {
            window.location.href = 'login.html';
        }, 2500);
    });

    /* Hide reset errors when user edits fields */
    $(document).on('input', '#dro-new-password, #dro-confirm-password', function () {
        $('.dro-fp-error').fadeOut(200);
    });

    /*
     * Stage 2 (WordPress):
     * Replace simulated screen-switch with real AJAX to wp-admin/admin-ajax.php
     * for both forgot-password and reset-password flows.
     */


    /* ============================================
       SUBSCRIPTION PAGE  —  subscription.html
       FAQ accordion toggle (custom — not Bootstrap)
       ============================================ */

    $(document).on('click', '.dro-faq-item', function () {
        var $this    = $(this);
        var isActive = $this.hasClass('active');

        /* Close all open items */
        $('.dro-faq-item.active')
            .removeClass('active')
            .find('.dro-faq-answer')
            .slideUp(220);

        /* Open the clicked item if it was closed */
        if (!isActive) {
            $this.addClass('active')
                 .find('.dro-faq-answer')
                 .slideDown(220);
        }
    });


    /* ============================================
       DASHBOARD PAGE  —  dashboard.html
       Mobile sidebar toggle
       ============================================ */

    function droCloseSidebar() {
        $('#dro-dashboard-sidebar').removeClass('dro-sidebar-open');
        $('#dro-sidebar-overlay').removeClass('dro-overlay-active');
        $('body').removeClass('dro-no-scroll');
    }

    function droOpenSidebar() {
        $('#dro-dashboard-sidebar').addClass('dro-sidebar-open');
        $('#dro-sidebar-overlay').addClass('dro-overlay-active');
        $('body').addClass('dro-no-scroll');
    }

    $(document).on('click', '#dro-sidebar-toggle', function () {
        if ($('#dro-dashboard-sidebar').hasClass('dro-sidebar-open')) {
            droCloseSidebar();
        } else {
            droOpenSidebar();
        }
    });

    $(document).on('click', '#dro-sidebar-overlay', function () {
        droCloseSidebar();
    });

    /* Close sidebar when a nav link is tapped on mobile */
    $(document).on('click', '.dro-sidebar-nav a', function () {
        if (window.innerWidth <= 991) {
            droCloseSidebar();
        }
    });


    /* ============================================
       DASHBOARD — Notification bell dropdown
       ============================================ */

    function droCloseNotifyDropdown() {
        $('.dro-notify-dropdown').removeClass('dro-notify-dropdown-open');
        $('.dro-topbar-notify').removeClass('dro-notify-open').attr('aria-expanded', 'false');
    }

    $(document).on('click', '.dro-topbar-notify', function (e) {
        e.stopPropagation();
        var $wrap = $(this).closest('.dro-notify-wrap');
        var $dropdown = $wrap.find('.dro-notify-dropdown');
        var isOpen = $dropdown.hasClass('dro-notify-dropdown-open');

        droCloseNotifyDropdown();

        if (!isOpen) {
            $dropdown.addClass('dro-notify-dropdown-open');
            $(this).addClass('dro-notify-open').attr('aria-expanded', 'true');
        }
    });

    /* Close dropdown when clicking outside */
    $(document).on('click', function (e) {
        if (!$(e.target).closest('.dro-notify-wrap').length) {
            droCloseNotifyDropdown();
        }
    });

    /* Prevent dropdown clicks from closing it */
    $(document).on('click', '.dro-notify-dropdown', function (e) {
        e.stopPropagation();
    });


    /* ============================================
       VIDEO LIBRARY PAGE  —  video-library.html
       Search + category filter
       ============================================ */

    var droActiveFilter = 'all';

    function droFilterLibrary() {
        var query = $.trim($('#dro-library-search-input').val()).toLowerCase();
        var visible = 0;

        $('.dro-library-item').each(function () {
            var $item     = $(this);
            var category  = $item.data('category');
            var title     = $item.find('.dro-lib-title').text().toLowerCase();
            var catMatch  = droActiveFilter === 'all' || category === droActiveFilter;
            var textMatch = !query || title.indexOf(query) !== -1;

            if (catMatch && textMatch) {
                $item.show();
                visible++;
            } else {
                $item.hide();
            }
        });

        if (visible === 0) {
            $('#dro-library-empty').fadeIn(200);
            $('.dro-library-pagination').hide();
        } else {
            $('#dro-library-empty').hide();
            $('.dro-library-pagination').show();
        }
    }

    $(document).on('click', '.dro-filter-btn', function () {
        $('.dro-filter-btn').removeClass('active');
        $(this).addClass('active');
        droActiveFilter = $(this).data('filter');
        droFilterLibrary();
    });

    $(document).on('input', '#dro-library-search-input', function () {
        droFilterLibrary();
    });

    $(document).on('submit', '#dro-library-search-form', function (e) {
        e.preventDefault();
        droFilterLibrary();
    });


    /* ============================================
       SINGLE VIDEO PAGE  —  single-video.html
       Play button + comment form
       ============================================ */

    /* Load YouTube embed on play click */
    $(document).on('click', '#dro-video-play-btn', function () {
        var $player = $('#dro-video-player');
        var $iframe = $('#dro-video-embed iframe');
        var src     = $iframe.data('src');

        if (src && !$iframe.attr('src')) {
            $iframe.attr('src', src);
        }

        $player.addClass('dro-is-playing');
    });

    /* Post comment, reply, like — demo (Stage 2: AJAX to WordPress) */
    function doaLiveCommentsEnabled() {
        return typeof doaAcademy !== 'undefined' && $('#dro-comment-form[data-doa-comments="1"]').length > 0;
    }

    function droEscapeHtml(text) {
        return $('<span>').text(text).html();
    }

    function droUpdateCommentCount(delta) {
        var num = parseInt($('.dro-comment-count').text().replace(/\D/g, ''), 10) || 0;
        num += delta;
        $('.dro-comment-count').text('(' + num + ')');
        $('#dro-video-comment-count').html('<i class="far fa-comment"></i> ' + num + ' comments');
    }

    function droBuildCommentActions(replyTargetId) {
        return '<div class="dro-comment-actions">' +
            '<button type="button" class="dro-comment-like-btn"><i class="far fa-thumbs-up"></i> <span>0</span></button>' +
            '<button type="button" class="dro-comment-reply-btn" data-target="' + replyTargetId + '"><i class="fas fa-reply"></i> Reply</button>' +
        '</div>' +
        '<div class="dro-reply-form-wrap dro-reply-form-hidden" id="' + replyTargetId + '">' +
            '<textarea class="form_control dro-reply-textarea" placeholder="Write a reply..." rows="2"></textarea>' +
            '<button type="button" class="main-btn primary-btn dro-post-reply-btn">Post Reply</button>' +
        '</div>' +
        '<div class="dro-comment-replies"></div>';
    }

    function droBuildReplyHtml(text) {
        return '<div class="dro-comment-item dro-comment-reply">' +
            '<span class="dro-comment-avatar">SM</span>' +
            '<div class="dro-comment-body">' +
                '<div class="dro-comment-head"><strong>Sarah Mitchell</strong><span>Just now</span></div>' +
                '<p>' + droEscapeHtml(text) + '</p>' +
                '<div class="dro-comment-actions">' +
                    '<button type="button" class="dro-comment-like-btn"><i class="far fa-thumbs-up"></i> <span>0</span></button>' +
                '</div>' +
            '</div></div>';
    }

    /* Video like button */
    $(document).on('click', '#dro-video-like-btn', function () {
        if ($('[data-doa-single-video="1"]').length) {
            return;
        }

        var $btn   = $(this);
        var $count = $('#dro-video-like-count');
        var num    = parseInt($count.text(), 10) || 0;

        if ($btn.hasClass('dro-liked')) {
            $btn.removeClass('dro-liked');
            $btn.find('i').removeClass('fas').addClass('far');
            $count.text(num - 1);
        } else {
            $btn.addClass('dro-liked');
            $btn.find('i').removeClass('far').addClass('fas');
            $count.text(num + 1);
        }
    });

    /* Comment like button */
    $(document).on('click', '.dro-comment-like-btn', function () {
        if (doaLiveCommentsEnabled()) {
            return;
        }

        var $btn  = $(this);
        var $span = $btn.find('span');
        var num   = parseInt($span.text(), 10) || 0;

        if ($btn.hasClass('dro-liked')) {
            $btn.removeClass('dro-liked');
            $btn.find('i').removeClass('fas').addClass('far');
            $span.text(num - 1);
        } else {
            $btn.addClass('dro-liked');
            $btn.find('i').removeClass('far').addClass('fas');
            $span.text(num + 1);
        }
    });

    /* Toggle reply form */
    $(document).on('click', '.dro-comment-reply-btn', function () {
        if (doaLiveCommentsEnabled()) {
            return;
        }

        var targetId = $(this).data('target');
        var $form      = $('#' + targetId);

        $('.dro-reply-form-wrap').not($form).addClass('dro-reply-form-hidden');
        $form.toggleClass('dro-reply-form-hidden');

        if (!$form.hasClass('dro-reply-form-hidden')) {
            $form.find('.dro-reply-textarea').focus();
        }
    });

    /* Post reply — wire parent id for nested comments */
    $(document).on('click', '.dro-post-reply-btn', function () {
        if (doaLiveCommentsEnabled()) {
            return;
        }

        var $form  = $(this).closest('.dro-reply-form-wrap');
        var text   = $.trim($form.find('.dro-reply-textarea').val());
        if (!text) return;

        var $replies = $form.siblings('.dro-comment-replies').first();
        if (!$replies.length) {
            $replies = $form.closest('.dro-comment-body').find('> .dro-comment-replies').first();
        }

        $replies.append(droBuildReplyHtml(text));
        $form.find('.dro-reply-textarea').val('');
        $form.addClass('dro-reply-form-hidden');
        droUpdateCommentCount(1);
    });

    /* Post new top-level comment */
    $(document).on('submit', '#dro-comment-form', function (e) {
        if (doaLiveCommentsEnabled()) {
            return;
        }

        e.preventDefault();

        var text = $.trim($('#dro-comment-input').val());
        if (!text) return false;

        var commentId = 'reply-c' + Date.now();
        var newComment =
            '<div class="dro-comment-item" data-comment-id="' + commentId + '">' +
                '<span class="dro-comment-avatar">SM</span>' +
                '<div class="dro-comment-body">' +
                    '<div class="dro-comment-head">' +
                        '<strong>Sarah Mitchell</strong>' +
                        '<span>Just now</span>' +
                    '</div>' +
                    '<p>' + droEscapeHtml(text) + '</p>' +
                    droBuildCommentActions(commentId) +
                '</div>' +
            '</div>';

        $('#dro-comment-list').prepend(newComment);
        $('#dro-comment-input').val('');
        droUpdateCommentCount(1);
    });


    /* ============================================
       ADMIN DASHBOARD  —  admin-dashboard.html
       ============================================ */

    var droAdminVideoFilter = 'all';
    var droAdminCommentFilter = 'all';
    var droAdminMemberFilter = 'all';

    var DRO_CATEGORIES_KEY = 'dro_video_categories';
    var DRO_CAT_COLORS = ['green', 'orange', 'blue'];

    function droSlugify(text) {
        return $.trim(text).toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
    }

    function droGetDefaultCategories() {
        return [
            { slug: 'grow-guides', name: 'Grow Guides', color: 'green' },
            { slug: 'troubleshooting', name: 'Troubleshooting', color: 'orange' },
            { slug: 'feeding-schedules', name: 'Feeding Schedules', color: 'blue' }
        ];
    }

    function droGetCategories() {
        var stored = localStorage.getItem(DRO_CATEGORIES_KEY);
        if (stored) {
            try {
                return JSON.parse(stored);
            } catch (err) {
                return droGetDefaultCategories();
            }
        }
        return droGetDefaultCategories();
    }

    function droSaveCategories(cats) {
        localStorage.setItem(DRO_CATEGORIES_KEY, JSON.stringify(cats));
    }

    function droCatColorClass(color) {
        return 'dro-cat-' + color;
    }

    function droPopulateCategorySelects() {
        var cats = droGetCategories();

        $('.dro-category-select').each(function () {
            var $select = $(this);
            var current = $select.val();

            $select.find('option:not(:first)').remove();
            cats.forEach(function (cat) {
                $select.append($('<option>', { value: cat.slug, text: cat.name }));
            });

            if (current) {
                $select.val(current);
            }
        });
    }

    function droPopulateCategoryFilters() {
        var cats = droGetCategories();
        var $filters = $('#dro-admin-video-filters');

        if (!$filters.length) {
            return;
        }

        $filters.find('.dro-filter-btn:not([data-admin-filter="all"])').remove();
        cats.forEach(function (cat) {
            $filters.append(
                '<button type="button" class="dro-filter-btn" data-admin-filter="' + cat.slug + '">' + cat.name + '</button>'
            );
        });
    }

    function droPopulateLibraryFilters() {
        var cats = droGetCategories();
        var $filters = $('#dro-library-filters');

        if (!$filters.length) {
            return;
        }

        $filters.find('.dro-filter-btn:not([data-filter="all"])').remove();
        cats.forEach(function (cat) {
            $filters.append(
                '<button type="button" class="dro-filter-btn" data-filter="' + cat.slug + '">' + cat.name + '</button>'
            );
        });
    }

    function droRenderCategoryTable(cats) {
        var $tbody = $('#dro-category-list');

        if (!$tbody.length) {
            return;
        }

        $tbody.empty();
        cats.forEach(function (cat) {
            $tbody.append(
                '<tr data-slug="' + cat.slug + '">' +
                    '<td data-label="Category"><span class="dro-video-cat ' + droCatColorClass(cat.color) + '">' + cat.name + '</span></td>' +
                    '<td data-label="Actions" class="dro-admin-actions">' +
                        '<button type="button" class="dro-action-btn dro-action-delete dro-admin-delete-category"><i class="fas fa-trash-alt"></i> Delete</button>' +
                    '</td>' +
                '</tr>'
            );
        });

        $('#dro-category-count').text(cats.length + ' total');
    }

    function droInitAdminCategories() {
        if (!droIsAdminPage()) {
            return;
        }

        if ($('[data-doa-admin-upload="1"]').length) {
            return;
        }

        if (!localStorage.getItem(DRO_CATEGORIES_KEY)) {
            droSaveCategories(droGetDefaultCategories());
        }

        droPopulateCategorySelects();
        droPopulateCategoryFilters();
        droPopulateLibraryFilters();

        if ($('#dro-category-list').length) {
            droRenderCategoryTable(droGetCategories());
        }
    }

    function droFormatFileSize(bytes) {
        if (!bytes || bytes < 1) {
            return '0 B';
        }
        if (bytes < 1048576) {
            return (bytes / 1024).toFixed(1) + ' KB';
        }
        return (bytes / 1048576).toFixed(1) + ' MB';
    }

    function droResetUploadProgress() {
        $('#dro-upload-progress-wrap').attr('hidden', 'hidden');
        $('#dro-upload-progress-fill').css('width', '0%');
        $('#dro-upload-progress-pct').text('0%');
        $('#dro-upload-progress-meta').text('0 MB of 0 MB');
        $('#dro-upload-progress-file').text('');
        $('#dro-upload-submit-btn').prop('disabled', false);
    }

    function droSimulateVideoUpload(file, onComplete) {
        var total = file && file.size ? file.size : 5242880;
        var fileName = file && file.name ? file.name : 'video.mp4';
        var $wrap = $('#dro-upload-progress-wrap');
        var $fill = $('#dro-upload-progress-fill');
        var $pct = $('#dro-upload-progress-pct');
        var $meta = $('#dro-upload-progress-meta');
        var $fileLabel = $('#dro-upload-progress-file');
        var $btn = $('#dro-upload-submit-btn');
        var progress = 0;

        $('#dro-upload-success').hide();
        $wrap.removeAttr('hidden').show();
        $btn.prop('disabled', true);
        $fileLabel.text('File: ' + fileName);

        var timer = setInterval(function () {
            progress += Math.random() * 7 + 3;

            if (progress >= 100) {
                progress = 100;
                clearInterval(timer);
                $fill.css('width', '100%');
                $pct.text('100%');
                $meta.text(droFormatFileSize(total) + ' of ' + droFormatFileSize(total) + ' — complete');
                $('#dro-upload-progress-label').html('<i class="fas fa-check-circle mr-2"></i>Upload complete');

                setTimeout(function () {
                    if (onComplete) {
                        onComplete();
                    }
                }, 500);
                return;
            }

            var uploaded = Math.floor(total * (progress / 100));
            $fill.css('width', progress + '%');
            $pct.text(Math.floor(progress) + '%');
            $meta.text(droFormatFileSize(uploaded) + ' of ' + droFormatFileSize(total));
        }, 120);
    }

    function droAdminFilterVideos() {
        var query = $.trim($('#dro-admin-video-search').val()).toLowerCase();

        $('.dro-admin-video-row').each(function () {
            var $row = $(this);
            var category = $row.data('category');
            var title = $row.find('.dro-admin-video-cell strong').text().toLowerCase();
            var catMatch = droAdminVideoFilter === 'all' || category === droAdminVideoFilter;
            var textMatch = !query || title.indexOf(query) !== -1;

            $row.toggle(catMatch && textMatch);
        });
    }

    function droAdminFilterComments() {
        var query = $.trim($('#dro-admin-comment-search').val()).toLowerCase();

        $('.dro-admin-comment-row').each(function () {
            var $row = $(this);
            var type = $row.data('comment-type');
            var text = $row.text().toLowerCase();
            var typeMatch = droAdminCommentFilter === 'all' || type === droAdminCommentFilter;
            var textMatch = !query || text.indexOf(query) !== -1;

            $row.toggle(typeMatch && textMatch);
        });

        var visible = $('.dro-admin-comment-row:visible').length;
        $('#dro-admin-comments-count').text(visible + ' showing');
    }

    function droAdminFilterMembers() {
        var query = $.trim($('#dro-admin-member-search').val()).toLowerCase();

        $('.dro-admin-member-row').each(function () {
            var $row = $(this);
            var status = $row.data('member-status');
            var text = $row.text().toLowerCase();
            var statusMatch = droAdminMemberFilter === 'all' || status === droAdminMemberFilter;
            var textMatch = !query || text.indexOf(query) !== -1;

            $row.toggle(statusMatch && textMatch);
        });
    }

    function droAdminUpdateMemberRow($row, status) {
        var $badge = $row.find('.dro-status-badge');
        var $actions = $row.find('.dro-admin-actions');

        $row.attr('data-member-status', status);

        if (status === 'active') {
            $badge.attr('class', 'dro-status-badge dro-status-active').text('Active');
            $actions.html(
                '<button type="button" class="dro-action-btn dro-action-view">View</button>' +
                '<button type="button" class="dro-action-btn dro-action-suspend">Suspend</button>'
            );
        } else if (status === 'suspended') {
            $badge.attr('class', 'dro-status-badge dro-status-suspended').text('Suspended');
            $actions.html(
                '<button type="button" class="dro-action-btn dro-action-view">View</button>' +
                '<button type="button" class="dro-action-btn dro-action-reactivate">Reactivate</button>'
            );
        } else if (status === 'pending') {
            $badge.attr('class', 'dro-status-badge dro-status-pending').text('Pending');
            $actions.html(
                '<button type="button" class="dro-action-btn dro-action-view">View</button>' +
                '<button type="button" class="dro-action-btn dro-action-cancel">Cancel</button>'
            );
        }
    }

    /* Show selected filename on file input change */
    $(document).on('change', '.dro-admin-file', function () {
        var fileName = $(this)[0].files.length ? $(this)[0].files[0].name : 'Choose file';
        $(this).siblings('.dro-admin-file-label').find('span').text(fileName);
    });

    $(document).on('change', '#dro-video-file', function () {
        var file = this.files.length ? this.files[0] : null;
        var $size = $('#dro-video-file-size');

        if (file && $size.length) {
            $size.text('Selected file size: ' + droFormatFileSize(file.size)).removeAttr('hidden');
        } else if ($size.length) {
            $size.text('').attr('hidden', 'hidden');
        }
    });

    /* Upload video form — demo progress + success (skipped when Bunny upload is active) */
    $(document).on('submit', '#dro-upload-form', function (e) {
        if (typeof doaAcademy !== 'undefined' && doaAcademy.bunnyEnabled) {
            e.preventDefault();
            return;
        }

        if ($('[data-doa-admin-upload="1"]').length) {
            e.preventDefault();
            return;
        }

        e.preventDefault();

        var $form = $(this);
        var videoFile = $('#dro-video-file')[0].files.length ? $('#dro-video-file')[0].files[0] : null;

        droSimulateVideoUpload(videoFile, function () {
            $('#dro-upload-success').fadeIn(300);
            $form[0].reset();
            $('#dro-video-file').siblings('.dro-admin-file-label').find('span').text('Choose video file (MP4, MOV, WEBM)');
            $('#dro-thumb-file').siblings('.dro-admin-file-label').find('span').text('Choose thumbnail image');
            $('#dro-video-file-size').text('').attr('hidden', 'hidden');
            droPopulateCategorySelects();
            droResetUploadProgress();
            $('#dro-upload-progress-label').html('<i class="fas fa-spinner fa-spin mr-2"></i>Uploading video...');

            setTimeout(function () {
                $('#dro-upload-success').fadeOut(400);
            }, 4000);
        });
    });

    /* Send notification form — demo success */
    $(document).on('submit', '#dro-notify-form', function (e) {
        e.preventDefault();
        $('#dro-notify-success').fadeIn(300);
        this.reset();
        setTimeout(function () {
            $('#dro-notify-success').fadeOut(400);
        }, 4000);
    });

    $(document).on('submit', '#dro-category-form', function (e) {
        if ($('[data-doa-admin-upload="1"]').length) {
            e.preventDefault();
            return;
        }

        e.preventDefault();

        var name = $.trim($('#dro-category-name').val());
        var slug = droSlugify(name);
        var cats = droGetCategories();

        if (!name) {
            return;
        }

        if (cats.some(function (cat) { return cat.slug === slug; })) {
            window.alert('This category already exists.');
            return;
        }

        cats.push({
            slug: slug,
            name: name,
            color: DRO_CAT_COLORS[cats.length % DRO_CAT_COLORS.length]
        });

        droSaveCategories(cats);
        droRenderCategoryTable(cats);
        droPopulateCategorySelects();
        droPopulateCategoryFilters();
        droPopulateLibraryFilters();

        $('#dro-category-name').val('');
        $('#dro-category-success').fadeIn(300);
        setTimeout(function () {
            $('#dro-category-success').fadeOut(400);
        }, 4000);
    });

    $(document).on('click', '.dro-admin-delete-category', function () {
        if ($('[data-doa-admin-upload="1"]').length) {
            return;
        }

        var $row = $(this).closest('tr');
        var slug = $row.data('slug');
        var cats = droGetCategories().filter(function (cat) {
            return cat.slug !== slug;
        });

        if (cats.length === 0) {
            window.alert('You must keep at least one category.');
            return;
        }

        droSaveCategories(cats);
        $row.fadeOut(250, function () {
            droRenderCategoryTable(cats);
            droPopulateCategorySelects();
            droPopulateCategoryFilters();
            droPopulateLibraryFilters();
        });
    });

    $(document).on('click', '#dro-admin-video-filters .dro-filter-btn', function () {
        if ($('[data-doa-admin-videos="1"]').length) {
            return;
        }

        $('#dro-admin-video-filters .dro-filter-btn').removeClass('active');
        $(this).addClass('active');
        droAdminVideoFilter = $(this).data('admin-filter');
        droAdminFilterVideos();
    });

    $(document).on('input', '#dro-admin-video-search', function () {
        if ($('[data-doa-admin-videos="1"]').length) {
            return;
        }

        droAdminFilterVideos();
    });

    $(document).on('click', '#dro-admin-comment-filters .dro-filter-btn', function () {
        $('#dro-admin-comment-filters .dro-filter-btn').removeClass('active');
        $(this).addClass('active');
        droAdminCommentFilter = $(this).data('comment-filter');
        droAdminFilterComments();
    });

    $(document).on('input', '#dro-admin-comment-search', droAdminFilterComments);

    $(document).on('click', '#dro-admin-member-filters .dro-filter-btn', function () {
        $('#dro-admin-member-filters .dro-filter-btn').removeClass('active');
        $(this).addClass('active');
        droAdminMemberFilter = $(this).data('member-filter');
        droAdminFilterMembers();
    });

    $(document).on('input', '#dro-admin-member-search', droAdminFilterMembers);

    $(document).on('click', '.dro-admin-delete-comment', function () {
        var $row = $(this).closest('tr');
        $row.fadeOut(250, function () {
            $(this).remove();
            droAdminFilterComments();
        });
    });

    $(document).on('click', '.dro-admin-video-row .dro-action-delete', function () {
        if ($('[data-doa-admin-videos="1"]').length) {
            return;
        }

        if (window.confirm('Delete this video from the library?')) {
            $(this).closest('tr').fadeOut(250, function () {
                $(this).remove();
            });
        }
    });

    $(document).on('click', '.dro-admin-member-row .dro-action-suspend', function () {
        droAdminUpdateMemberRow($(this).closest('tr'), 'suspended');
        droAdminFilterMembers();
    });

    $(document).on('click', '.dro-admin-member-row .dro-action-reactivate', function () {
        droAdminUpdateMemberRow($(this).closest('tr'), 'active');
        droAdminFilterMembers();
    });

    $(document).on('click', '.dro-admin-member-row .dro-action-cancel', function () {
        droAdminUpdateMemberRow($(this).closest('tr'), 'suspended');
        droAdminFilterMembers();
    });


    /* ============================================
       PROFILE PAGE  —  profile.html
       ============================================ */

    function droIsLiveProfilePage() {
        return typeof doaAcademy !== 'undefined' && $('[data-doa-profile="1"]').length > 0;
    }

    function droGetInitials(name) {
        var trimmed = $.trim(name || '');
        if (!trimmed) {
            return 'DO';
        }
        var parts = trimmed.split(/\s+/);
        if (parts.length >= 2) {
            return (parts[0].charAt(0) + parts[parts.length - 1].charAt(0)).toUpperCase();
        }
        return trimmed.substring(0, 2).toUpperCase();
    }

    function droGetProfileName() {
        var name = $.trim($('#dro-profile-fullname').val());
        if (name) {
            return name;
        }
        name = $.trim($('#dro-profile-display-name').text());
        if (name) {
            return name;
        }
        return $.trim($('.dro-dashboard-body:not(.dro-admin-body) .dro-topbar-name').text()) || '';
    }

    function droApplyProfileAvatar(dataUrl, initials) {
        initials = initials || droGetInitials(droGetProfileName());

        var $profileLg = $('#dro-profile-avatar-lg');
        if ($profileLg.length) {
            if (dataUrl) {
                $profileLg.addClass('has-photo');
                var $profileImg = $profileLg.find('.dro-avatar-img');
                if (!$profileImg.length) {
                    $profileImg = $('<img class="dro-avatar-img" alt="Profile photo">');
                    $profileLg.append($profileImg);
                }
                $profileImg.attr('src', dataUrl).show();
                $profileLg.find('.dro-avatar-initials').hide();
            } else {
                $profileLg.removeClass('has-photo');
                $profileLg.find('.dro-avatar-img').remove();
                $profileLg.find('.dro-avatar-initials').text(initials).show();
            }
        }

        $('.dro-dashboard-body:not(.dro-admin-body) .dro-topbar-avatar').each(function () {
            var $avatar = $(this);
            if (dataUrl) {
                $avatar.addClass('has-photo').html(
                    '<img class="dro-avatar-img" src="' + dataUrl + '" alt="">'
                );
            } else {
                $avatar.removeClass('has-photo').text(initials);
            }
        });

        if ($('#dro-profile-photo-remove').length) {
            if (dataUrl) {
                $('#dro-profile-photo-remove').removeAttr('hidden');
            } else {
                $('#dro-profile-photo-remove').attr('hidden', 'hidden');
            }
        }
    }

    function droLoadProfileAvatar() {
        var saved = localStorage.getItem(DRO_AVATAR_KEY);
        var initials = droGetInitials(droGetProfileName());
        droApplyProfileAvatar(saved, initials);
    }

    function droShowProfilePhotoError(message) {
        var $error = $('#dro-profile-photo-error');
        if (!$error.length) {
            return;
        }
        if (message) {
            $error.text(message).removeAttr('hidden');
        } else {
            $error.text('').attr('hidden', 'hidden');
        }
    }

    function droIsAllowedProfileImage(file) {
        if (!file) {
            return false;
        }

        if (/^image\/(jpeg|png|webp|jfif|pjpeg)$/i.test(file.type || '')) {
            return true;
        }

        return /\.(jpe?g|jfif|png|webp)$/i.test(file.name || '');
    }

    function droHandleProfilePhoto(file) {
        if (!file) {
            return;
        }

        if (!droIsAllowedProfileImage(file)) {
            droShowProfilePhotoError('Please choose a JPG, JFIF, PNG, or WEBP image.');
            $('#dro-profile-photo-input').val('');
            return;
        }

        if (file.size > DRO_AVATAR_MAX) {
            droShowProfilePhotoError('Image must be 2MB or smaller.');
            $('#dro-profile-photo-input').val('');
            return;
        }

        droShowProfilePhotoError('');

        var reader = new FileReader();
        reader.onload = function (event) {
            var dataUrl = event.target.result;
            localStorage.setItem(DRO_AVATAR_KEY, dataUrl);
            droApplyProfileAvatar(dataUrl, droGetInitials(droGetProfileName()));
        };
        reader.readAsDataURL(file);
    }

    $(document).on('change', '#dro-profile-photo-input', function () {
        if (droIsLiveProfilePage()) {
            return;
        }

        var file = this.files.length ? this.files[0] : null;
        droHandleProfilePhoto(file);
    });

    $(document).on('click', '#dro-profile-photo-remove', function () {
        if (droIsLiveProfilePage()) {
            return;
        }

        localStorage.removeItem(DRO_AVATAR_KEY);
        $('#dro-profile-photo-input').val('');
        $('#dro-profile-photo-filename').text('Choose image (JPG, JFIF, PNG, WEBP — max 2MB)');
        droShowProfilePhotoError('');
        droApplyProfileAvatar(null, droGetInitials(droGetProfileName()));
    });

    $(document).on('input', '#dro-profile-fullname', function () {
        if (droIsLiveProfilePage()) {
            return;
        }

        var name = $.trim($(this).val());
        var initials = droGetInitials(name);

        if (!$('#dro-profile-display-name').length) {
            return;
        }

        $('#dro-profile-display-name').text(name);
        $('.dro-dashboard-body:not(.dro-admin-body) .dro-topbar-name').text(name);

        if (!localStorage.getItem(DRO_AVATAR_KEY)) {
            droApplyProfileAvatar(null, initials);
        }
    });

    $(document).on('submit', '#dro-profile-form', function (e) {
        if (droIsLiveProfilePage()) {
            return;
        }

        e.preventDefault();

        var name = droGetProfileName();
        $('#dro-profile-display-name').text(name);
        $('.dro-dashboard-body:not(.dro-admin-body) .dro-topbar-name').text(name);

        if (!localStorage.getItem(DRO_AVATAR_KEY)) {
            droApplyProfileAvatar(null, droGetInitials(name));
        }

        $('#dro-profile-success').fadeIn(300);
        setTimeout(function () {
            $('#dro-profile-success').fadeOut(400);
        }, 4000);
    });


    /* ============================================
       ADMIN PROFILE  —  admin-profile.html
       ============================================ */

    function droGetDefaultAdminProfile() {
        return {
            name: 'Dr Organics Admin',
            email: 'admin@drorganics.co.uk'
        };
    }

    function droGetAdminProfile() {
        var stored = localStorage.getItem(DRO_ADMIN_PROFILE_KEY);

        if (stored) {
            try {
                return JSON.parse(stored);
            } catch (err) {
                return droGetDefaultAdminProfile();
            }
        }

        return droGetDefaultAdminProfile();
    }

    function droSaveAdminProfile(profile) {
        localStorage.setItem(DRO_ADMIN_PROFILE_KEY, JSON.stringify(profile));
    }

    function droGetAdminProfileName() {
        var name = $.trim($('#dro-admin-profile-fullname').val());

        if (name) {
            return name;
        }

        name = $.trim($('#dro-admin-profile-display-name').text());

        if (name) {
            return name;
        }

        return droGetAdminProfile().name;
    }

    function droApplyAdminProfileAvatar(dataUrl, initials) {
        initials = initials || droGetInitials(droGetAdminProfileName());
        var $profileLg = $('#dro-admin-profile-avatar-lg');
        var $topbarAvatar = $('#dro-admin-topbar-avatar');

        if ($profileLg.length) {
            if (dataUrl) {
                $profileLg.addClass('has-photo');
                var $profileImg = $profileLg.find('.dro-avatar-img');

                if (!$profileImg.length) {
                    $profileImg = $('<img class="dro-avatar-img" alt="Admin profile photo">');
                    $profileLg.append($profileImg);
                }

                $profileImg.attr('src', dataUrl).show();
                $profileLg.find('.dro-avatar-initials').hide();
            } else {
                $profileLg.removeClass('has-photo');
                $profileLg.find('.dro-avatar-img').remove();
                $profileLg.find('.dro-avatar-initials').text(initials).show();
            }
        }

        if ($topbarAvatar.length) {
            if (dataUrl) {
                $topbarAvatar.addClass('has-photo').html(
                    '<img class="dro-avatar-img" src="' + dataUrl + '" alt="">'
                );
            } else {
                $topbarAvatar.removeClass('has-photo').text(initials);
            }
        }

        if ($('#dro-admin-profile-photo-remove').length) {
            if (dataUrl) {
                $('#dro-admin-profile-photo-remove').removeAttr('hidden');
            } else {
                $('#dro-admin-profile-photo-remove').attr('hidden', 'hidden');
            }
        }
    }

    function droAdminProfileLiveEnabled() {
        return typeof doaAcademy !== 'undefined' && $('[data-doa-admin-profile="1"]').length > 0;
    }

    function droLoadAdminProfile() {
        if (!droIsAdminPage() || droAdminProfileLiveEnabled() || typeof doaAcademy !== 'undefined') {
            return;
        }

        var profile = droGetAdminProfile();
        var saved = localStorage.getItem(DRO_ADMIN_AVATAR_KEY);
        var initials = droGetInitials(profile.name);

        if ($('#dro-admin-profile-fullname').length) {
            $('#dro-admin-profile-fullname').val(profile.name);
            $('#dro-admin-profile-email').val(profile.email);
            $('#dro-admin-profile-display-name').text(profile.name);
            $('#dro-admin-profile-display-email').text(profile.email);
        }

        $('#dro-admin-topbar-name').text(profile.name);
        droApplyAdminProfileAvatar(saved, initials);
    }

    function droShowAdminProfilePhotoError(message) {
        var $error = $('#dro-admin-profile-photo-error');

        if (!$error.length) {
            return;
        }

        if (message) {
            $error.text(message).removeAttr('hidden');
        } else {
            $error.text('').attr('hidden', 'hidden');
        }
    }

    function droHandleAdminProfilePhoto(file) {
        if (!file) {
            return;
        }

        if (!droIsAllowedProfileImage(file)) {
            droShowAdminProfilePhotoError('Please choose a JPG, JFIF, PNG, or WEBP image.');
            $('#dro-admin-profile-photo-input').val('');
            return;
        }

        if (file.size > DRO_AVATAR_MAX) {
            droShowAdminProfilePhotoError('Image must be 2MB or smaller.');
            $('#dro-admin-profile-photo-input').val('');
            return;
        }

        droShowAdminProfilePhotoError('');

        var reader = new FileReader();
        reader.onload = function (event) {
            var dataUrl = event.target.result;
            localStorage.setItem(DRO_ADMIN_AVATAR_KEY, dataUrl);
            droApplyAdminProfileAvatar(dataUrl, droGetInitials(droGetAdminProfileName()));
        };
        reader.readAsDataURL(file);
    }

    $(document).on('change', '#dro-admin-profile-photo-input', function () {
        if (droAdminProfileLiveEnabled()) {
            return;
        }
        droHandleAdminProfilePhoto(this.files.length ? this.files[0] : null);
    });

    $(document).on('click', '#dro-admin-profile-photo-remove', function () {
        if (droAdminProfileLiveEnabled()) {
            return;
        }
        localStorage.removeItem(DRO_ADMIN_AVATAR_KEY);
        $('#dro-admin-profile-photo-input').val('');
        $('#dro-admin-profile-photo-filename').text('Choose image (JPG, JFIF, PNG, WEBP — max 2MB)');
        droShowAdminProfilePhotoError('');
        droApplyAdminProfileAvatar(null, droGetInitials(droGetAdminProfileName()));
    });

    $(document).on('input', '#dro-admin-profile-fullname', function () {
        if (droAdminProfileLiveEnabled()) {
            return;
        }
        var name = $.trim($(this).val());
        var initials = droGetInitials(name);

        if (!$('#dro-admin-profile-display-name').length) {
            return;
        }

        $('#dro-admin-profile-display-name').text(name || 'Dr Organics Admin');
        $('#dro-admin-topbar-name').text(name || 'Dr Organics Admin');

        if (!localStorage.getItem(DRO_ADMIN_AVATAR_KEY)) {
            droApplyAdminProfileAvatar(null, initials);
        }
    });

    $(document).on('input', '#dro-admin-profile-email', function () {
        if (droAdminProfileLiveEnabled()) {
            return;
        }
        var email = $.trim($(this).val());
        $('#dro-admin-profile-display-email').text(email || 'admin@drorganics.co.uk');
    });

    $(document).on('submit', '#dro-admin-profile-form', function (e) {
        if (droAdminProfileLiveEnabled()) {
            e.preventDefault();
            return;
        }
        e.preventDefault();

        var name = droGetAdminProfileName();
        var email = $.trim($('#dro-admin-profile-email').val()) || 'admin@drorganics.co.uk';

        droSaveAdminProfile({ name: name, email: email });

        $('#dro-admin-profile-display-name').text(name);
        $('#dro-admin-profile-display-email').text(email);
        $('#dro-admin-topbar-name').text(name);

        if (!localStorage.getItem(DRO_ADMIN_AVATAR_KEY)) {
            droApplyAdminProfileAvatar(null, droGetInitials(name));
        }

        $('#dro-admin-profile-success').fadeIn(300);
        setTimeout(function () {
            $('#dro-admin-profile-success').fadeOut(400);
        }, 4000);
    });


    /* ============================================
       SUBSCRIPTION MANAGE  —  subscription-manage.html
       ============================================ */

    $(document).on('click', '#dro-cancel-sub-btn', function () {
        $('#dro-cancel-modal').modal('show');
    });

    $(document).on('click', '#dro-confirm-cancel', function () {
        $('#dro-cancel-modal').modal('hide');
        droApplySubState(false);
    });


    /* ============================================
       NOTIFICATIONS PAGE  —  notifications.html
       ============================================ */

    var droNotifFilter = 'all';

    function droFilterNotifications() {
        $('.dro-notif-centre-item').each(function () {
            var type = $(this).data('notif-type');
            if (droNotifFilter === 'all' || type === droNotifFilter) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    }

    $(document).on('click', '#dro-notif-filters .dro-filter-btn', function () {
        $('#dro-notif-filters .dro-filter-btn').removeClass('active');
        $(this).addClass('active');
        droNotifFilter = $(this).data('notif-filter');
        droFilterNotifications();
    });

    $(document).on('click', '#dro-mark-all-read', function () {
        if ($('[data-doa-notifications="1"]').length) {
            return;
        }

        $('.dro-notif-centre-item').removeClass('unread');
        $('.dro-sidebar-count, .dro-topbar-notify-badge, .dro-notify-dropdown-count').fadeOut(200);
    });

    /* Logout — sidebar and topbar hover menu */
    function droHandleLogout(e) {
        if (typeof doaAcademy === 'undefined') {
            return;
        }

        e.preventDefault();

        var redirect = doaAcademy.redirects ? doaAcademy.redirects.login : '';
        var nonce = doaAcademy.nonces ? doaAcademy.nonces.logout : '';

        if (!nonce) {
            if (redirect) {
                window.location.href = redirect;
            }
            return;
        }

        $.ajax({
            url: doaAcademy.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'doa_logout',
                nonce: nonce
            }
        }).always(function (response) {
            var target = redirect;

            if (response && response.data && response.data.redirect) {
                target = response.data.redirect;
            }

            if (target) {
                window.location.href = target;
            }
        });
    }

    $(document).on('click', '[data-doa-logout="1"], .dro-sidebar-logout', droHandleLogout);


})(window.jQuery);
