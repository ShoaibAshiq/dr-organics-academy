(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined') {
        return;
    }

    function isAdminPage() {
        return $('[data-doa-admin-page="1"]').length > 0 ||
            $('.dro-admin-sidebar').length > 0 ||
            (doaAcademy.pageKey && doaAcademy.pageKey.indexOf('admin_') === 0);
    }

    function getNonce(key) {
        return doaAcademy.nonces && doaAcademy.nonces[key] ? doaAcademy.nonces[key] : '';
    }

    function applyAdminHeaderProfile(admin) {
        admin = admin || {};

        var name = admin.full_name || '';
        var initials = admin.initials || 'AD';
        var avatar = admin.avatar || '';

        $('#dro-admin-topbar-name').text(name);

        var $avatar = $('#dro-admin-topbar-avatar');

        if ($avatar.length) {
            if (avatar) {
                $avatar.addClass('has-photo').html(
                    '<img class="dro-avatar-img" src="' + avatar + '" alt="">'
                );
            } else {
                $avatar.removeClass('has-photo').text(initials);
            }
        }
    }

    window.doaApplyAdminHeaderProfile = applyAdminHeaderProfile;

    function loadAdminHeaderProfile() {
        if (!getNonce('admin_profile')) {
            return;
        }

        $.ajax({
            url: doaAcademy.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            data: {
                action: 'doa_admin_get_profile',
                nonce: getNonce('admin_profile')
            }
        }).done(function (response) {
            if (!response || !response.success || !response.data || !response.data.admin) {
                return;
            }

            applyAdminHeaderProfile(response.data.admin);
        });
    }

    $(function () {
        if (!isAdminPage()) {
            return;
        }

        if ($('[data-doa-admin-profile="1"]').length) {
            return;
        }

        loadAdminHeaderProfile();
    });
}(jQuery));
