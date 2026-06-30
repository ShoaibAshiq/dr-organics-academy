(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined' || !$('[data-doa-admin-subscriptions="1"]').length) {
        return;
    }

    var state = {
        status: 'all',
        search: '',
        page: 1,
        extendSubscriptionId: 0
    };

    var searchTimer = null;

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

    function statusBadge(subscription) {
        var cls = subscription.badge_class || 'dro-status-pending';
        var label = subscription.status_label || subscription.display_status || '';

        return '<span class="dro-status-badge ' + escapeHtml(cls) + '">' + escapeHtml(label) + '</span>';
    }

    function renderActions(subscription) {
        var actions = '<button type="button" class="dro-action-btn dro-action-view" data-member-id="' + subscription.member_id + '">History</button>';

        if (subscription.status !== 'cancelled' && subscription.display_status !== 'cancelled') {
            actions += '<button type="button" class="dro-action-btn dro-action-extend" data-subscription-id="' + subscription.id + '">Extend</button>';
            actions += '<button type="button" class="dro-action-btn dro-action-cancel" data-subscription-id="' + subscription.id + '">Cancel</button>';
        }

        return actions;
    }

    function renderRow(subscription) {
        return '<tr class="dro-admin-subscription-row" data-subscription-id="' + subscription.id + '">' +
            '<td data-label="Member"><strong>' + escapeHtml(subscription.member_name) + '</strong></td>' +
            '<td data-label="Plan">' + escapeHtml(subscription.plan_name) + '</td>' +
            '<td data-label="Amount">' + escapeHtml(subscription.price_label) + '</td>' +
            '<td data-label="Start">' + escapeHtml(subscription.start_label) + '</td>' +
            '<td data-label="End">' + escapeHtml(subscription.end_label) + '</td>' +
            '<td data-label="Status">' + statusBadge(subscription) + '</td>' +
            '<td data-label="Actions" class="dro-admin-actions">' + renderActions(subscription) + '</td>' +
        '</tr>';
    }

    function renderPagination(pagination) {
        var $pagination = $('#dro-admin-subscriptions-pagination');
        var pages = (pagination && pagination.pages) || 0;
        var page = (pagination && pagination.page) || 1;

        if (pages <= 1) {
            $pagination.empty().prop('hidden', true);
            return;
        }

        var html = '';
        for (var i = 1; i <= pages; i += 1) {
            html += '<button type="button" class="dro-pagination-btn' + (i === page ? ' active' : '') + '" data-page="' + i + '">' + i + '</button>';
        }

        $pagination.html(html).prop('hidden', false);
    }

    function renderPaymentHistory(history) {
        var html = '<ul class="dro-admin-payment-history">';

        (history || []).forEach(function (item) {
            html += '<li>' + escapeHtml(item.plan_name) + ' — ' + escapeHtml(item.price_label) + ' (' + escapeHtml(item.status_label) + ', ' + escapeHtml(item.date_label) + ')</li>';
        });

        html += '</ul>';

        $('#dro-admin-payment-history-body').html(html);
        $('#dro-admin-payment-history-modal').prop('hidden', false).show();
    }

    function loadPageStats() {
        ajaxPost('doa_admin_subscription_page_stats', 'admin_subscription_stats', {}).done(function (response) {
            if (!response || !response.success) {
                return;
            }

            var data = response.data || {};
            var $cards = $('#dro-admin-subscription-stats .dro-stat-card');

            if ($cards.length >= 3) {
                $($cards[0]).find('.dro-stat-num').html(data.revenue_month || '0');
                $($cards[1]).find('.dro-stat-num').text(data.active_subscriptions || 0);
                $($cards[2]).find('.dro-stat-num').text(data.failed_payments || 0);
            }
        });
    }

    function loadSubscriptions() {
        var $tbody = $('#dro-admin-subscriptions-list');

        if (!$tbody.length) {
            return;
        }

        $tbody.html('<tr><td colspan="7" class="doa-admin-loading-note">Loading subscriptions...</td></tr>');

        ajaxPost('doa_admin_get_subscriptions', 'admin_subscriptions', {
            status: state.status,
            search: state.search,
            page: state.page
        }).done(function (response) {
            if (!response || !response.success) {
                $tbody.html('<tr><td colspan="7" class="doa-admin-loading-note">Could not load subscriptions. Please refresh the page.</td></tr>');
                return;
            }

            var data = response.data || {};
            var subscriptions = data.subscriptions || [];

            $tbody.empty();

            if (!subscriptions.length) {
                $tbody.html('<tr><td colspan="7" class="doa-admin-loading-note">No subscriptions found.</td></tr>');
            } else {
                subscriptions.forEach(function (subscription) {
                    $tbody.append(renderRow(subscription));
                });
            }

            $('#dro-admin-subscriptions-count').text(((data.pagination && data.pagination.total) || 0) + ' total');
            renderPagination(data.pagination);
        }).fail(function () {
            $tbody.html('<tr><td colspan="7" class="doa-admin-loading-note">Could not load subscriptions. Please refresh the page.</td></tr>');
        });
    }

    function downloadCsv(csv, filename) {
        var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        var link = document.createElement('a');
        var url = URL.createObjectURL(blob);

        link.href = url;
        link.download = filename || 'subscriptions.csv';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }

    $(function () {
        $(document).on('click', '#dro-admin-subscription-filters .dro-filter-btn', function () {
            $('#dro-admin-subscription-filters .dro-filter-btn').removeClass('active');
            $(this).addClass('active');
            state.status = $(this).data('subscription-filter') || 'all';
            state.page = 1;
            loadSubscriptions();
        });

        $(document).on('input', '#dro-admin-subscription-search', function () {
            var value = $.trim($(this).val());
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                state.search = value;
                state.page = 1;
                loadSubscriptions();
            }, 300);
        });

        $(document).on('click', '#dro-admin-subscriptions-pagination .dro-pagination-btn', function () {
            state.page = parseInt($(this).data('page'), 10) || 1;
            loadSubscriptions();
        });

        $(document).on('click', '#dro-admin-export-subscriptions', function () {
            ajaxPost('doa_admin_export_subscriptions', 'admin_export_subscriptions', {
                status: state.status,
                search: state.search
            }).done(function (response) {
                if (!response || !response.success || !response.data) {
                    return;
                }

                downloadCsv(response.data.csv, response.data.filename);
            });
        });

        $(document).on('click', '.dro-admin-subscription-row .dro-action-view', function () {
            var memberId = $(this).data('member-id');
            ajaxPost('doa_admin_member_payment_history', 'admin_payment_history', { member_id: memberId }).done(function (response) {
                if (response && response.success) {
                    renderPaymentHistory((response.data || {}).history);
                }
            });
        });

        $(document).on('click', '.dro-admin-subscription-row .dro-action-cancel', function () {
            var subscriptionId = $(this).data('subscription-id');

            if (!window.confirm('Cancel this subscription?')) {
                return;
            }

            ajaxPost('doa_admin_cancel_subscription', 'admin_cancel_subscription', {
                subscription_id: subscriptionId
            }).done(function () {
                loadSubscriptions();
                loadPageStats();
            });
        });

        $(document).on('click', '.dro-admin-subscription-row .dro-action-extend', function () {
            state.extendSubscriptionId = $(this).data('subscription-id') || 0;
            $('#dro-admin-extend-days').val(30);
            $('#dro-admin-extend-subscription-modal').prop('hidden', false).show();
        });

        $(document).on('click', '#dro-admin-extend-confirm', function () {
            var days = parseInt($('#dro-admin-extend-days').val(), 10) || 0;

            if (!state.extendSubscriptionId || days < 1) {
                return;
            }

            ajaxPost('doa_admin_extend_subscription', 'admin_extend_subscription', {
                subscription_id: state.extendSubscriptionId,
                days: days
            }).done(function () {
                $('#dro-admin-extend-subscription-modal').prop('hidden', true).hide();
                state.extendSubscriptionId = 0;
                loadSubscriptions();
                loadPageStats();
            });
        });

        $(document).on('click', '[data-doa-close-modal="payment-history"], #dro-admin-payment-history-modal .dro-admin-modal-close', function () {
            $('#dro-admin-payment-history-modal').prop('hidden', true).hide();
        });

        $(document).on('click', '[data-doa-close-modal="extend-subscription"], #dro-admin-extend-subscription-modal .dro-admin-modal-close', function () {
            $('#dro-admin-extend-subscription-modal').prop('hidden', true).hide();
            state.extendSubscriptionId = 0;
        });

        loadPageStats();
        loadSubscriptions();
    });
}(jQuery));
