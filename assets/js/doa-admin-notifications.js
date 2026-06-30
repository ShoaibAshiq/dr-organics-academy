(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined') {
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

    function audienceLabel(audience) {
        var labels = {
            all: 'All members',
            active_subscription: 'Active subscribers',
            expired_subscription: 'Expired subscribers',
            single: 'Single member'
        };

        return labels[audience] || audience;
    }

    function updateSubmitLabel(audience) {
        var $btn = $('#dro-notify-form button[type="submit"]');

        if (!$btn.length) {
            return;
        }

        var text = 'Send Notification';

        if (audience === 'all') {
            text = 'Send to All Members';
        } else if (audience === 'single') {
            text = 'Send to Member';
        } else if (audience === 'active_subscription') {
            text = 'Send to Active Subscribers';
        } else if (audience === 'expired_subscription') {
            text = 'Send to Expired Subscribers';
        }

        $btn.html('<i class="fas fa-paper-plane mr-2"></i> ' + text);
    }

    function renderHistory(history) {
        var $list = $('#dro-admin-notif-history');

        if (!$list.length) {
            return;
        }

        $list.empty();

        if (!history || !history.length) {
            $list.append('<li><span>No notifications sent yet.</span></li>');
            return;
        }

        history.forEach(function (item) {
            $list.append(
                '<li data-send-group="' + escapeHtml(item.send_group) + '">' +
                    '<div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;">' +
                        '<div>' +
                            '<strong>' + escapeHtml(item.title) + '</strong>' +
                            '<span>' + escapeHtml(item.message) + ' — ' + escapeHtml(item.time_ago) + ' (' + escapeHtml(String(item.recipients)) + ' recipients)</span>' +
                        '</div>' +
                        '<button type="button" class="dro-action-btn dro-action-delete dro-admin-delete-notification" data-send-group="' + escapeHtml(item.send_group) + '"><i class="fas fa-trash-alt"></i></button>' +
                    '</div>' +
                '</li>'
            );
        });
    }

    function loadHistory() {
        ajaxPost('doa_admin_get_notification_history', 'admin_notification_history').done(function (response) {
            if (response && response.success) {
                renderHistory(response.data.history || []);
            }
        });
    }

    function loadMembers() {
        ajaxPost('doa_admin_get_notification_members', 'admin_notification_members').done(function (response) {
            if (!response || !response.success) {
                return;
            }

            var $select = $('#dro-notify-member');
            $select.find('option:not(:first)').remove();

            (response.data.members || []).forEach(function (member) {
                $select.append($('<option>', { value: member.id, text: member.name }));
            });
        });
    }

    function disableDemoHandlers() {
        $(document).off('submit', '#dro-notify-form');
    }

    function init() {
        if (!$('[data-doa-admin-notifications="1"]').length) {
            return;
        }

        disableDemoHandlers();
        loadMembers();
        loadHistory();

        $(document).on('change', '#dro-notify-audience', function () {
            var audience = $(this).val();
            var $wrap = $('#dro-notify-member-wrap');

            if (audience === 'single') {
                $wrap.removeAttr('hidden').show();
            } else {
                $wrap.attr('hidden', 'hidden').hide();
            }

            updateSubmitLabel(audience);
        });

        $('#dro-notify-audience').trigger('change');

        $(document).on('submit', '#dro-notify-form', function (e) {
            e.preventDefault();

            var audience = $('#dro-notify-audience').val();
            var payload = {
                audience: audience,
                member_id: $('#dro-notify-member').val(),
                title: $.trim($('#dro-notify-title').val()),
                message: $.trim($('#dro-notify-message').val()),
                type: $('#dro-notify-type').val()
            };

            ajaxPost('doa_admin_send_notification', 'admin_send_notification', payload).done(function (response) {
                if (!response || !response.success) {
                    window.alert((response && response.data && response.data.message) || 'Could not send notification.');
                    return;
                }

                var $success = $('#dro-notify-success');
                $success.find('span').text(response.data.message || 'Notification sent.');
                $success.fadeIn(300);
                $('#dro-notify-form')[0].reset();
                $('#dro-notify-audience').trigger('change');
                renderHistory(response.data.history || []);

                setTimeout(function () {
                    $success.fadeOut(400);
                }, 4000);
            });
        });

        $(document).on('click', '.dro-admin-delete-notification', function () {
            if (!window.confirm('Delete this notification from all member inboxes?')) {
                return;
            }

            var sendGroup = $(this).data('send-group');

            ajaxPost('doa_admin_delete_notification_batch', 'admin_delete_notification', {
                send_group: sendGroup
            }).done(function (response) {
                if (response && response.success) {
                    renderHistory(response.data.history || []);
                }
            });
        });
    }

    $(function () {
        init();
    });
}(jQuery));
