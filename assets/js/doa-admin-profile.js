(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined' || !$('[data-doa-admin-profile="1"]').length) {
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

    function applyAvatar($el, avatarUrl, initials) {
        if (!$el.length) {
            return;
        }

        if (avatarUrl) {
            $el.addClass('has-photo').html(
                '<img class="dro-avatar-img" src="' + avatarUrl + '" alt="">'
            );
        } else {
            $el.removeClass('has-photo').text(initials || 'AD');
        }
    }

    function renderProfile(data) {
        var admin = data.admin || {};
        var stats = data.stats || {};

        $('#dro-admin-profile-fullname').val(admin.full_name || '');
        $('#dro-admin-profile-email').val(admin.email || '');
        $('#dro-admin-profile-display-name').text(admin.full_name || '');
        $('#dro-admin-profile-display-email').text(admin.email || '');
        $('#dro-admin-topbar-name').text(admin.full_name || '');
        $('.dro-profile-since').html('<i class="far fa-calendar-alt"></i> ' + (admin.since_label || ''));

        var $profileLg = $('#dro-admin-profile-avatar-lg');
        if ($profileLg.length) {
            if (admin.avatar) {
                $profileLg.addClass('has-photo');
                if (!$profileLg.find('.dro-avatar-img').length) {
                    $profileLg.append('<img class="dro-avatar-img" alt="Admin profile photo">');
                }
                $profileLg.find('.dro-avatar-img').attr('src', admin.avatar).show();
                $profileLg.find('.dro-avatar-initials').hide();
                $('#dro-admin-profile-photo-remove').removeAttr('hidden');
            } else {
                $profileLg.removeClass('has-photo');
                $profileLg.find('.dro-avatar-img').remove();
                $profileLg.find('.dro-avatar-initials').text(admin.initials || 'AD').show();
                $('#dro-admin-profile-photo-remove').attr('hidden', 'hidden');
            }
        }

        applyAvatar($('#dro-admin-topbar-avatar'), admin.avatar, admin.initials);

        if (typeof window.doaApplyAdminHeaderProfile === 'function') {
            window.doaApplyAdminHeaderProfile(admin);
        }

        var $statsList = $('.dro-admin-profile-summary .dro-profile-stats-list');
        if ($statsList.length) {
            $statsList.find('li').eq(0).find('strong').text(stats.role || '');
            $statsList.find('li').eq(1).find('strong').text(stats.videos_uploaded || 0);
            $statsList.find('li').eq(2).find('strong').text(stats.members_managed || 0);
            $statsList.find('li').eq(3).find('strong').text(stats.last_login_label || '');
        }

        $('#dro-admin-profile-photo-filename').text('Choose image (JPG, JFIF, PNG, WEBP — max 2MB)');
    }

    function showError(message) {
        var $error = $('#dro-admin-profile-photo-error');
        $error.text(message || 'Unable to save profile.').removeAttr('hidden');
        $('#dro-admin-profile-success').hide();
    }

    function loadProfile() {
        ajaxPost('doa_admin_get_profile', 'admin_profile').done(function (response) {
            if (!response || !response.success || !response.data) {
                return;
            }

            renderProfile(response.data);
        });
    }

    function unbindDemoHandlers() {
        $(document).off('change', '#dro-admin-profile-photo-input');
        $(document).off('click', '#dro-admin-profile-photo-remove');
        $(document).off('input', '#dro-admin-profile-fullname');
        $(document).off('input', '#dro-admin-profile-email');
        $(document).off('submit', '#dro-admin-profile-form');
    }

    $(function () {
        unbindDemoHandlers();

        $(document).on('input', '#dro-admin-profile-fullname', function () {
            var name = $.trim($(this).val());
            $('#dro-admin-profile-display-name').text(name);
            $('#dro-admin-topbar-name').text(name);
        });

        $(document).on('input', '#dro-admin-profile-email', function () {
            $('#dro-admin-profile-display-email').text($.trim($(this).val()));
        });

        $(document).on('change', '#dro-admin-profile-photo-input', function () {
            var file = this.files && this.files[0];

            if (!file) {
                return;
            }

            $('#dro-admin-profile-photo-filename').text(file.name);
            $('#dro-admin-profile-photo-error').text('').attr('hidden', 'hidden');
        });

        $(document).on('click', '#dro-admin-profile-photo-remove', function () {
            var formData = new FormData();
            formData.append('action', 'doa_admin_update_profile');
            formData.append('nonce', getNonce('admin_update_profile'));
            formData.append('fullname', $('#dro-admin-profile-fullname').val());
            formData.append('email', $('#dro-admin-profile-email').val());
            formData.append('remove_photo', '1');

            $.ajax({
                url: doaAcademy.ajaxUrl,
                method: 'POST',
                dataType: 'json',
                data: formData,
                processData: false,
                contentType: false
            }).done(function (response) {
                if (response && response.success && response.data && response.data.profile) {
                    renderProfile(response.data.profile);
                }
            });
        });

        $(document).on('submit', '#dro-admin-profile-form', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            var formData = new FormData(this);
            formData.append('action', 'doa_admin_update_profile');
            formData.append('nonce', getNonce('admin_update_profile'));

            var $btn = $(this).find('button[type="submit"]').first();
            $btn.prop('disabled', true);

            $.ajax({
                url: doaAcademy.ajaxUrl,
                method: 'POST',
                dataType: 'json',
                data: formData,
                processData: false,
                contentType: false
            }).done(function (response) {
                if (!response || !response.success) {
                    showError(response && response.data && response.data.message ? response.data.message : 'Unable to save profile.');
                    return;
                }

                $('#dro-admin-profile-photo-error').text('').attr('hidden', 'hidden');
                $('#dro-admin-profile-success').find('span').text(response.data.message || 'Profile updated successfully.');
                $('#dro-admin-profile-success').fadeIn(300);

                if (response.data.profile) {
                    renderProfile(response.data.profile);
                }

                $('#dro-admin-profile-password').val('');
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                showError(response.data && response.data.message ? response.data.message : 'Unable to save profile.');
            }).always(function () {
                $btn.prop('disabled', false);
            });
        });

        loadProfile();
    });
}(jQuery));
