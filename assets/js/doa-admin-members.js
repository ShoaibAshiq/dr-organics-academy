(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined' || !$('[data-doa-admin-members="1"]').length) {
        return;
    }

    var state = {
        status: 'all',
        search: '',
        page: 1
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

    function statusBadge(member) {
        var status = member.subscription_status || member.status || 'none';
        var cls = 'dro-status-pending';
        var label = status;

        if (status === 'active') {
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

    function renderActions(member) {
        var actions = '<button type="button" class="dro-action-btn dro-action-view" data-member-id="' + member.id + '">View</button>';

        if (member.status === 'suspended') {
            actions += '<button type="button" class="dro-action-btn dro-action-reactivate" data-member-id="' + member.id + '">Reactivate</button>';
        } else {
            actions += '<button type="button" class="dro-action-btn dro-action-suspend" data-member-id="' + member.id + '">Suspend</button>';
        }

        actions += '<button type="button" class="dro-action-btn dro-action-delete" data-member-id="' + member.id + '">Delete</button>';

        return actions;
    }

    function renderRow(member) {
        return '<tr class="dro-admin-member-row" data-member-id="' + member.id + '" data-member-status="' + escapeHtml(member.status) + '">' +
            '<td data-label="Name"><strong>' + escapeHtml(member.full_name) + '</strong></td>' +
            '<td data-label="Email">' + escapeHtml(member.email) + '</td>' +
            '<td data-label="Status">' + statusBadge(member) + '</td>' +
            '<td data-label="Joined">' + escapeHtml(member.joined_label) + '</td>' +
            '<td data-label="Actions" class="dro-admin-actions">' + renderActions(member) + '</td>' +
        '</tr>';
    }

    function renderPagination(pagination) {
        var $pagination = $('#dro-admin-members-pagination');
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

    function renderMemberDetail(member) {
        var html = '<div class="dro-admin-member-detail">' +
            '<p><strong>Email:</strong> ' + escapeHtml(member.email) + '</p>' +
            '<p><strong>Phone:</strong> ' + escapeHtml(member.phone || '—') + '</p>' +
            '<p><strong>Status:</strong> ' + escapeHtml(member.status_label) + '</p>' +
            '<p><strong>Joined:</strong> ' + escapeHtml(member.joined_label) + '</p>' +
            '<p><strong>Videos watched:</strong> ' + (member.videos_watched || 0) + '</p>' +
            '<p><strong>Comments:</strong> ' + (member.comments_count || 0) + '</p>' +
            '<h4>Subscription History</h4><ul>';

        (member.subscription_history || []).forEach(function (sub) {
            html += '<li>' + escapeHtml(sub.plan_name) + ' — ' + escapeHtml(sub.price_label) + ' (' + escapeHtml(sub.status_label) + ', ' + escapeHtml(sub.start_label) + ' – ' + escapeHtml(sub.end_label) + ')</li>';
        });

        html += '</ul><h4>Recent Comments</h4><ul>';

        (member.comments || []).forEach(function (comment) {
            html += '<li><strong>' + escapeHtml(comment.video_title) + ':</strong> ' + escapeHtml(comment.comment) + ' <em>(' + escapeHtml(comment.status) + ', ' + escapeHtml(comment.time_ago) + ')</em></li>';
        });

        html += '</ul></div>';

        $('#dro-admin-member-detail-title').text(member.full_name || 'Member Details');
        $('#dro-admin-member-detail-body').html(html);
        $('#dro-admin-member-detail-modal').prop('hidden', false).addClass('is-open');
        $('body').addClass('doa-modal-open');
    }

    function loadMembers() {
        var $tbody = $('#dro-admin-members-list');

        if ($tbody.length) {
            $tbody.empty();
        }

        ajaxPost('doa_admin_get_members', 'admin_members', {
            status: state.status,
            search: state.search,
            page: state.page
        }).done(function (response) {
            if (!response || !response.success) {
                return;
            }

            var data = response.data || {};

            $tbody.empty();

            (data.members || []).forEach(function (member) {
                $tbody.append(renderRow(member));
            });

            $('#dro-admin-members-count').text(((data.pagination && data.pagination.total) || 0) + ' total');
            renderPagination(data.pagination);
        });
    }

    function unbindDemoHandlers() {
        $(document).off('click', '#dro-admin-member-filters .dro-filter-btn');
        $(document).off('input', '#dro-admin-member-search');
        $(document).off('click', '.dro-admin-member-row .dro-action-suspend');
        $(document).off('click', '.dro-admin-member-row .dro-action-reactivate');
        $(document).off('click', '.dro-admin-member-row .dro-action-cancel');
    }

    $(function () {
        unbindDemoHandlers();

        $(document).on('click', '#dro-admin-member-filters .dro-filter-btn', function () {
            $('#dro-admin-member-filters .dro-filter-btn').removeClass('active');
            $(this).addClass('active');
            state.status = $(this).data('member-filter') || 'all';
            state.page = 1;
            loadMembers();
        });

        $(document).on('input', '#dro-admin-member-search', function () {
            var value = $.trim($(this).val());
            clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                state.search = value;
                state.page = 1;
                loadMembers();
            }, 300);
        });

        $(document).on('click', '#dro-admin-members-pagination .dro-pagination-btn', function () {
            state.page = parseInt($(this).data('page'), 10) || 1;
            loadMembers();
        });

        $(document).on('click', '.dro-admin-member-row .dro-action-view', function () {
            var memberId = $(this).data('member-id');
            ajaxPost('doa_admin_get_member', 'admin_get_member', { member_id: memberId }).done(function (response) {
                if (response && response.success && response.data && response.data.member) {
                    renderMemberDetail(response.data.member);
                }
            });
        });

        $(document).on('click', '.dro-admin-member-row .dro-action-suspend', function () {
            var memberId = $(this).data('member-id');
            ajaxPost('doa_admin_suspend_member', 'admin_suspend_member', { member_id: memberId }).done(function () {
                loadMembers();
            });
        });

        $(document).on('click', '.dro-admin-member-row .dro-action-reactivate', function () {
            var memberId = $(this).data('member-id');
            ajaxPost('doa_admin_reactivate_member', 'admin_reactivate_member', { member_id: memberId }).done(function () {
                loadMembers();
            });
        });

        $(document).on('click', '.dro-admin-member-row .dro-action-delete', function () {
            var memberId = $(this).data('member-id');

            if (!window.confirm('Delete this member permanently? This cannot be undone.')) {
                return;
            }

            ajaxPost('doa_admin_delete_member', 'admin_delete_member', { member_id: memberId }).done(function () {
                loadMembers();
            });
        });

        $(document).on('click', '[data-doa-close-modal="member-detail"], #dro-admin-member-detail-modal .dro-admin-modal-close', function () {
            $('#dro-admin-member-detail-modal').prop('hidden', true).removeClass('is-open');
            $('body').removeClass('doa-modal-open');
        });

        loadMembers();
    });
}(jQuery));
