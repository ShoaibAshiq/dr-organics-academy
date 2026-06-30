(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined') {
        return;
    }

    var adminVideoFilter = 'all';
    var adminVideos = [];
    var adminCategories = [];

    function getNonce(key) {
        return doaAcademy.nonces && doaAcademy.nonces[key] ? doaAcademy.nonces[key] : '';
    }

    function getAjaxErrorMessage(xhr, fallback) {
        var data = xhr && xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : {};

        return data.message || fallback;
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

    function ajaxPostPromise(action, nonceKey, data) {
        return new Promise(function (resolve, reject) {
            ajaxPost(action, nonceKey, data)
                .done(function (response) {
                    if (response && response.success) {
                        resolve(response);
                        return;
                    }

                    reject(new Error((response && response.data && response.data.message) || 'Request failed.'));
                })
                .fail(function (xhr) {
                    reject(new Error(getAjaxErrorMessage(xhr, 'Request failed.')));
                });
        });
    }

    function ajaxFormData(action, nonceKey, formData) {
        formData.append('action', action);
        formData.append('nonce', getNonce(nonceKey));

        return $.ajax({
            url: doaAcademy.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            data: formData,
            processData: false,
            contentType: false
        });
    }

    function escapeHtml(text) {
        return $('<span>').text(text || '').html();
    }

    function catClass(color) {
        return 'dro-cat-' + (color || 'green');
    }

    function formatFileSize(bytes) {
        if (!bytes) {
            return '0 MB';
        }

        if (bytes >= 1073741824) {
            return (bytes / 1073741824).toFixed(2) + ' GB';
        }

        if (bytes >= 1048576) {
            return (bytes / 1048576).toFixed(2) + ' MB';
        }

        return (bytes / 1024).toFixed(1) + ' KB';
    }

    function populateCategorySelects(categories, selected) {
        $('.dro-category-select').each(function () {
            var $select = $(this);
            var current = selected || $select.val();

            $select.find('option:not(:first)').remove();

            (categories || []).forEach(function (cat) {
                $select.append($('<option>', { value: cat.slug, text: cat.name }));
            });

            if (current) {
                $select.val(current);
            }
        });
    }

    function populateAdminFilters(categories) {
        var $filters = $('#dro-admin-video-filters');

        if (!$filters.length) {
            return;
        }

        $filters.find('.dro-filter-btn:not([data-admin-filter="all"])').remove();

        (categories || []).forEach(function (cat) {
            $filters.append(
                '<button type="button" class="dro-filter-btn" data-admin-filter="' + escapeHtml(cat.slug) + '">' +
                    escapeHtml(cat.name) +
                '</button>'
            );
        });
    }

    function getAdminVideoUrl(videoId) {
        if (doaAcademy.pageUrls && doaAcademy.pageUrls.admin_single_video) {
            var adminUrl = doaAcademy.pageUrls.admin_single_video;

            if (adminUrl.indexOf('academy-admin-video') !== -1) {
                return adminUrl + (String(adminUrl).indexOf('?') >= 0 ? '&' : '?') + 'video_id=' + encodeURIComponent(videoId);
            }
        }

        if (doaAcademy.pageUrls && doaAcademy.pageUrls.single_video) {
            return doaAcademy.pageUrls.single_video + (String(doaAcademy.pageUrls.single_video).indexOf('?') >= 0 ? '&' : '?') + 'video_id=' + encodeURIComponent(videoId);
        }

        return '#';
    }

    function renderAdminVideoRow(video) {
        var thumb = video.thumbnail
            ? '<div class="dro-admin-video-thumb"><img src="' + escapeHtml(video.thumbnail) + '" alt=""></div>'
            : '<div class="dro-admin-video-thumb dro-admin-video-thumb-placeholder"><i class="fas fa-play"></i></div>';

        var statusLabel = video.status === 'published' ? 'Published' : 'Draft';
        var toggleLabel = video.status === 'published' ? 'Unpublish' : 'Publish';
        var toggleIcon = video.status === 'published' ? 'fa-eye-slash' : 'fa-eye';
        var videoUrl = getAdminVideoUrl(video.id);
        var commentsCount = parseInt(video.comments_count, 10) || 0;

        return (
            '<tr class="dro-admin-video-row" data-video-id="' + video.id + '" data-category="' + escapeHtml(video.category.slug) + '" data-status="' + escapeHtml(video.status) + '">' +
                '<td data-label="Video">' +
                    '<div class="dro-admin-video-cell">' +
                        thumb +
                        '<strong><a href="' + escapeHtml(videoUrl) + '" class="doa-admin-video-link">' + escapeHtml(video.title) + '</a></strong>' +
                        (video.status !== 'published' ? ' <span class="dro-status-badge dro-status-pending">Draft</span>' : '') +
                    '</div>' +
                '</td>' +
                '<td data-label="Category"><span class="dro-video-cat ' + catClass(video.category.color) + '">' + escapeHtml(video.category.name) + '</span></td>' +
                '<td data-label="Views">' + escapeHtml(video.views_label || '0') + '</td>' +
                '<td data-label="Comments">' +
                    '<button type="button" class="dro-action-btn dro-action-view dro-action-view-comments" data-video-id="' + video.id + '"><i class="far fa-comment"></i> View (' + commentsCount + ')</button>' +
                '</td>' +
                '<td data-label="Likes">' + escapeHtml(String(video.likes_count || 0)) + '</td>' +
                '<td data-label="Published">' + escapeHtml(video.published_label || video.time_ago || '') + '</td>' +
                '<td data-label="Actions" class="dro-admin-actions">' +
                    '<button type="button" class="dro-action-btn dro-action-edit"><i class="fas fa-edit"></i> Edit</button>' +
                    '<button type="button" class="dro-action-btn dro-action-toggle"><i class="fas ' + toggleIcon + '"></i> ' + toggleLabel + '</button>' +
                    '<button type="button" class="dro-action-btn dro-action-delete"><i class="fas fa-trash-alt"></i> Delete</button>' +
                '</td>' +
            '</tr>'
        );
    }

    function filterAdminVideos() {
        var query = $.trim($('#dro-admin-video-search').val()).toLowerCase();

        $('.dro-admin-video-row').each(function () {
            var $row = $(this);
            var category = $row.data('category');
            var title = $row.find('.dro-admin-video-cell strong').text().toLowerCase();
            var catMatch = adminVideoFilter === 'all' || category === adminVideoFilter;
            var textMatch = !query || title.indexOf(query) !== -1;

            $row.toggle(catMatch && textMatch);
        });
    }

    function loadAdminVideos() {
        var $tbody = $('#dro-admin-videos-list');

        if (!$tbody.length) {
            return;
        }

        $tbody.empty();

        ajaxPost('doa_admin_get_videos', 'admin_videos').done(function (response) {
            if (!response || !response.success) {
                return;
            }

            adminVideos = response.data.videos || [];
            adminCategories = response.data.categories || [];

            populateCategorySelects(adminCategories);
            populateAdminFilters(adminCategories);

            $tbody.empty();
            adminVideos.forEach(function (video) {
                $tbody.append(renderAdminVideoRow(video));
            });

            filterAdminVideos();
        });
    }

    function resetUploadProgress() {
        $('#dro-upload-progress-wrap').attr('hidden', 'hidden').hide();
        $('#dro-upload-progress-fill').css('width', '0%');
        $('#dro-upload-progress-pct').text('0%');
        $('#dro-upload-progress-meta').text('0 MB of 0 MB');
        $('#dro-upload-progress-file').text('');
        $('#dro-upload-submit-btn').prop('disabled', false);
    }

    function showUploadProgress(file) {
        var $wrap = $('#dro-upload-progress-wrap');
        var $btn = $('#dro-upload-submit-btn');

        $('#dro-upload-success').hide();
        $wrap.removeAttr('hidden').show();
        $('#dro-upload-progress-label').html('<i class="fas fa-spinner fa-spin mr-2"></i>Uploading video...');
        $btn.prop('disabled', true);

        if (file) {
            $('#dro-upload-progress-file').text(file.name);
            $('#dro-upload-progress-meta').text('0 MB of ' + formatFileSize(file.size));
        }
    }

    function updateUploadProgress(loaded, total) {
        var pct = total ? Math.min(100, Math.round((loaded / total) * 100)) : 0;

        $('#dro-upload-progress-fill').css('width', pct + '%');
        $('#dro-upload-progress-pct').text(pct + '%');
        $('#dro-upload-progress-meta').text(formatFileSize(loaded) + ' of ' + formatFileSize(total));
    }

    function uploadVideoFile(bunnyVideoId, file) {
        return new Promise(function (resolve, reject) {
            var formData = new FormData();
            formData.append('action', 'doa_admin_upload_video_file');
            formData.append('nonce', getNonce('admin_upload_video'));
            formData.append('bunny_video_id', bunnyVideoId);
            formData.append('video', file);

            var xhr = new XMLHttpRequest();
            xhr.open('POST', doaAcademy.ajaxUrl, true);

            xhr.upload.addEventListener('progress', function (event) {
                if (event.lengthComputable) {
                    updateUploadProgress(event.loaded, event.total);
                }
            });

            xhr.onload = function () {
                var response;

                try {
                    response = JSON.parse(xhr.responseText);
                } catch (error) {
                    reject(new Error('Upload failed.'));
                    return;
                }

                if (xhr.status >= 200 && xhr.status < 300 && response && response.success) {
                    resolve(response);
                    return;
                }

                reject(new Error((response && response.data && response.data.message) || 'Upload failed.'));
            };

            xhr.onerror = function () {
                reject(new Error('Upload failed.'));
            };

            xhr.send(formData);
        });
    }

    function showUploadSuccess(video) {
        var $success = $('#dro-upload-success');

        if (video && video.thumbnail) {
            $success.html(
                '<i class="fas fa-check-circle"></i>' +
                '<span>Video uploaded successfully.</span>' +
                '<div style="margin-top:12px;"><img src="' + escapeHtml(video.thumbnail) + '" alt="" style="max-width:180px;border-radius:8px;"></div>'
            );
        } else {
            $success.html(
                '<i class="fas fa-check-circle"></i>' +
                '<span>Video uploaded successfully. It is now live in the library.</span>'
            );
        }

        $('#dro-upload-progress-label').html('<i class="fas fa-check-circle mr-2"></i>Upload complete');
        $success.fadeIn(300);

        setTimeout(function () {
            $success.fadeOut(400);
        }, 5000);
    }

    function openEditModal(video) {
        var $modal = $('#dro-video-edit-modal');

        if (!$modal.length) {
            window.alert('Edit form is not available on this page. Please refresh and try again.');
            return;
        }

        if (!video) {
            window.alert('Could not load video details.');
            return;
        }

        $('#dro-edit-video-id').val(video.id);
        $('#dro-edit-video-title').val(video.title || '');
        $('#dro-edit-video-desc').val(video.description || '');
        populateCategorySelects(adminCategories, video.category && video.category.slug);
        $modal.removeAttr('hidden').addClass('is-open').css('display', 'flex');
        $('body').addClass('doa-modal-open');
    }

    function closeEditModal() {
        $('#dro-video-edit-modal').attr('hidden', 'hidden').removeClass('is-open').hide();
        $('body').removeClass('doa-modal-open');
    }

    function commentStatusBadge(status) {
        var cls = 'dro-status-pending';
        var label = status || 'pending';

        if (status === 'approved') {
            cls = 'dro-status-active';
            label = 'Approved';
        } else if (status === 'rejected') {
            cls = 'dro-status-suspended';
            label = 'Rejected';
        } else if (status === 'pending') {
            cls = 'dro-status-pending';
            label = 'Pending';
        }

        return '<span class="dro-status-badge ' + cls + '">' + escapeHtml(label) + '</span>';
    }

    function openCommentsModal(video) {
        var $modal = $('#dro-video-comments-modal');
        var $list = $('#dro-video-comments-list');

        if (!$modal.length || !video) {
            return;
        }

        $('#dro-video-comments-title').text('Comments — ' + (video.title || ''));
        $list.html('<li class="dro-video-comment-item dro-video-comment-loading"><i class="fas fa-spinner fa-spin"></i> Loading comments...</li>');
        $modal.removeAttr('hidden').addClass('is-open').css('display', 'flex');
        $('body').addClass('doa-modal-open');

        ajaxPost('doa_admin_get_video_comments', 'admin_video_comments', {
            video_id: video.id
        }).done(function (response) {
            if (!response || !response.success) {
                $list.html('<li class="dro-video-comment-item dro-video-comment-empty">Could not load comments.</li>');
                return;
            }

            var comments = (response.data && response.data.comments) || [];

            if (!comments.length) {
                $list.html('<li class="dro-video-comment-item dro-video-comment-empty"><i class="far fa-comment"></i> No comments yet.</li>');
                return;
            }

            $list.empty();
            comments.forEach(function (comment) {
                var member = comment.member || {};
                var initials = member.initials || (member.name ? member.name.charAt(0) : 'M');

                $list.append(
                    '<li class="dro-video-comment-item">' +
                        '<div class="dro-video-comment-head">' +
                            '<span class="dro-video-comment-avatar">' + escapeHtml(initials) + '</span>' +
                            '<div class="dro-video-comment-author">' +
                                '<strong>' + escapeHtml(member.name || 'Member') + '</strong>' +
                                '<span class="dro-video-comment-meta">' + escapeHtml(comment.time_ago || '') + '</span>' +
                            '</div>' +
                            commentStatusBadge(comment.status) +
                        '</div>' +
                        '<p class="dro-video-comment-text">' + escapeHtml(comment.comment || '') + '</p>' +
                    '</li>'
                );
            });
        }).fail(function (xhr) {
            $list.html('<li class="dro-video-comment-item dro-video-comment-empty">' + escapeHtml(getAjaxErrorMessage(xhr, 'Could not load comments.')) + '</li>');
        });
    }

    function closeCommentsModal() {
        $('#dro-video-comments-modal').attr('hidden', 'hidden').removeClass('is-open').hide();
        $('body').removeClass('doa-modal-open');
    }

    function renderCategoryTable(categories) {
        var $tbody = $('#dro-category-list');

        if (!$tbody.length) {
            return;
        }

        $tbody.empty();

        (categories || []).forEach(function (cat) {
            $tbody.append(
                '<tr data-slug="' + escapeHtml(cat.slug) + '">' +
                    '<td data-label="Category"><span class="dro-video-cat ' + catClass(cat.color) + '">' + escapeHtml(cat.name) + '</span></td>' +
                    '<td data-label="Actions" class="dro-admin-actions">' +
                        '<button type="button" class="dro-action-btn dro-action-delete doa-delete-category" data-slug="' + escapeHtml(cat.slug) + '"><i class="fas fa-trash-alt"></i> Delete</button>' +
                    '</td>' +
                '</tr>'
            );
        });

        $('#dro-category-count').text((categories || []).length + ' total');
    }

    function refreshCategories(categories) {
        adminCategories = categories || [];
        populateCategorySelects(adminCategories);
        populateAdminFilters(adminCategories);
        renderCategoryTable(adminCategories);
    }

    function disableDemoHandlers() {
        $(document).off('submit', '#dro-upload-form');
        $(document).off('click', '#dro-admin-video-filters .dro-filter-btn');
        $(document).off('input', '#dro-admin-video-search');
        $(document).off('click', '.dro-admin-video-row .dro-action-delete');
        $(document).off('submit', '#dro-category-form');
        $(document).off('click', '.dro-admin-delete-category');
        $(document).off('click', '.doa-delete-category');
    }

    function consumeLegacyCategoryQueryParam() {
        var params = new URLSearchParams(window.location.search);
        var legacyName = params.get('name');

        if (!legacyName) {
            return '';
        }

        params.delete('name');
        var cleanQuery = params.toString();
        var cleanUrl = window.location.pathname + (cleanQuery ? '?' + cleanQuery : '') + window.location.hash;

        window.history.replaceState({}, document.title, cleanUrl);

        return $.trim(legacyName);
    }

    function initCategoryManagement() {
        if (!$('[data-doa-admin-upload="1"]').length) {
            return;
        }

        disableDemoHandlers();

        var pendingLegacyName = consumeLegacyCategoryQueryParam();

        function loadCategories(done) {
            ajaxPost('doa_admin_get_categories', 'admin_categories').done(function (response) {
                if (response && response.success) {
                    refreshCategories(response.data.categories || []);
                }

                if (typeof done === 'function') {
                    done(response);
                }
            }).fail(function () {
                if (typeof done === 'function') {
                    done(null);
                }
            });
        }

        function createCategory(name, done) {
            ajaxPost('doa_admin_create_category', 'admin_create_category', {
                name: name
            }).done(function (response) {
                if (!response || !response.success) {
                    window.alert((response && response.data && response.data.message) || 'Could not add category.');
                    if (typeof done === 'function') {
                        done(false);
                    }
                    return;
                }

                refreshCategories((response.data && response.data.categories) || []);
                $('#dro-category-name').val('');
                $('#dro-category-success').fadeIn(300);
                setTimeout(function () {
                    $('#dro-category-success').fadeOut(400);
                }, 3000);

                if (typeof done === 'function') {
                    done(true);
                }
            }).fail(function (xhr) {
                window.alert(getAjaxErrorMessage(xhr, 'Could not add category.'));
                if (typeof done === 'function') {
                    done(false);
                }
            });
        }

        loadCategories(function () {
            if (pendingLegacyName) {
                createCategory(pendingLegacyName);
            }
        });

        $(document).on('submit', '#dro-category-form', function (e) {
            e.preventDefault();

            var name = $.trim($('#dro-category-name').val());

            if (!name) {
                return;
            }

            createCategory(name);
        });

        $(document).on('click', '.doa-delete-category', function () {
            var slug = $(this).data('slug');

            if (!slug || !window.confirm('Delete this category?')) {
                return;
            }

            ajaxPost('doa_admin_delete_category', 'admin_delete_category', {
                slug: slug
            }).done(function (response) {
                if (!response || !response.success) {
                    window.alert((response && response.data && response.data.message) || 'Could not delete category.');
                    return;
                }

                refreshCategories((response.data && response.data.categories) || []);
            }).fail(function (xhr) {
                window.alert(getAjaxErrorMessage(xhr, 'Could not delete category.'));
            });
        });
    }

    function initUploadForm() {
        if (!$('[data-doa-admin-upload="1"]').length) {
            return;
        }

        if (!doaAcademy.bunnyEnabled) {
            return;
        }

        $(document).off('submit', '#dro-upload-form');

        $(document).on('submit', '#dro-upload-form', function (e) {
            e.preventDefault();

            var $form = $(this);
            var videoFile = $('#dro-video-file')[0].files.length ? $('#dro-video-file')[0].files[0] : null;
            var title = $.trim($('#dro-video-title').val());
            var description = $.trim($('#dro-video-desc').val());
            var category = $('#dro-video-category').val();
            var thumbFile = $('#dro-thumb-file')[0].files.length ? $('#dro-thumb-file')[0].files[0] : null;

            if (!videoFile || !title || !description || !category) {
                window.alert('Please complete all required fields and choose a video file.');
                return;
            }

            var allowedVideo = ['video/mp4', 'video/quicktime', 'video/webm'];
            if (allowedVideo.indexOf(videoFile.type) === -1) {
                window.alert('Only MP4, MOV, and WEBM video files are allowed.');
                return;
            }

            if (videoFile.size > 2147483648) {
                window.alert('Video file is too large.');
                return;
            }

            if (thumbFile) {
                var allowedImage = ['image/jpeg', 'image/png', 'image/webp'];
                if (allowedImage.indexOf(thumbFile.type) === -1) {
                    window.alert('Only JPG, PNG, and WEBP thumbnail images are allowed.');
                    return;
                }
            }

            var prepareData = new FormData();
            prepareData.append('title', title);

            if (thumbFile) {
                prepareData.append('thumbnail', thumbFile);
            }

            showUploadProgress(videoFile);

            ajaxFormData('doa_admin_prepare_video_upload', 'admin_prepare_upload', prepareData)
                .done(function (prepareResponse) {
                    if (!prepareResponse || !prepareResponse.success) {
                        resetUploadProgress();
                        window.alert((prepareResponse && prepareResponse.data && prepareResponse.data.message) || 'Could not prepare upload.');
                        return;
                    }

                    var prep = prepareResponse.data || {};

                    uploadVideoFile(prep.bunny_video_id, videoFile)
                        .then(function () {
                            return ajaxPostPromise('doa_admin_finalize_video_upload', 'admin_finalize_upload', {
                                bunny_video_id: prep.bunny_video_id,
                                title: title,
                                description: description,
                                category: category,
                                thumbnail: prep.thumbnail_url || '',
                                status: 'published'
                            });
                        })
                        .then(function (finalizeResponse) {
                            showUploadSuccess(finalizeResponse.data.video || null);
                            $form[0].reset();
                            $('#dro-video-file').siblings('.dro-admin-file-label').find('span').text('Choose video file (MP4, MOV, WEBM)');
                            $('#dro-thumb-file').siblings('.dro-admin-file-label').find('span').text('Choose thumbnail image');
                            $('#dro-video-file-size').text('').attr('hidden', 'hidden');
                            resetUploadProgress();
                        })
                        .catch(function (error) {
                            resetUploadProgress();
                            window.alert(error.message || 'Upload failed.');
                        });
                })
                .fail(function (xhr) {
                    resetUploadProgress();
                    window.alert(getAjaxErrorMessage(xhr, 'Could not prepare upload.'));
                });
        });
    }

    function initManagePage() {
        if (!$('[data-doa-admin-videos="1"]').length) {
            return;
        }

        disableDemoHandlers();
        loadAdminVideos();

        $(document).on('click', '#dro-admin-video-filters .dro-filter-btn', function () {
            $('#dro-admin-video-filters .dro-filter-btn').removeClass('active');
            $(this).addClass('active');
            adminVideoFilter = $(this).data('admin-filter') || 'all';
            filterAdminVideos();
        });

        $(document).on('input', '#dro-admin-video-search', filterAdminVideos);

        $(document).on('click', '.dro-admin-video-row .dro-action-edit', function (e) {
            e.preventDefault();
            e.stopPropagation();

            var videoId = parseInt($(this).closest('tr').data('video-id'), 10);
            var video = adminVideos.find(function (item) {
                return item.id === videoId;
            });

            openEditModal(video);
        });

        $(document).on('click', '.dro-action-view-comments', function (e) {
            e.preventDefault();

            var videoId = parseInt($(this).data('video-id'), 10);
            var video = adminVideos.find(function (item) {
                return item.id === videoId;
            });

            openCommentsModal(video);
        });

        $(document).on('click', '[data-doa-close-edit]', function () {
            closeEditModal();
        });

        $(document).on('click', '[data-doa-close-comments]', function () {
            closeCommentsModal();
        });

        $(document).on('submit', '#dro-video-edit-form', function (e) {
            e.preventDefault();

            ajaxPost('doa_admin_update_video', 'admin_update_video', {
                video_id: $('#dro-edit-video-id').val(),
                title: $('#dro-edit-video-title').val(),
                description: $('#dro-edit-video-desc').val(),
                category: $('#dro-edit-video-category').val()
            }).done(function (response) {
                if (!response || !response.success) {
                    window.alert((response && response.data && response.data.message) || 'Could not update video.');
                    return;
                }

                closeEditModal();
                loadAdminVideos();
            }).fail(function (xhr) {
                window.alert(getAjaxErrorMessage(xhr, 'Could not update video.'));
            });
        });

        $(document).on('click', '.dro-admin-video-row .dro-action-toggle', function () {
            var $row = $(this).closest('tr');
            var videoId = parseInt($row.data('video-id'), 10);

            ajaxPost('doa_admin_toggle_video_status', 'admin_toggle_status', {
                video_id: videoId
            }).done(function (response) {
                if (!response || !response.success) {
                    window.alert((response && response.data && response.data.message) || 'Could not update status.');
                    return;
                }

                loadAdminVideos();
            });
        });

        $(document).on('click', '.dro-admin-video-row .dro-action-delete', function () {
            if (!window.confirm('Delete this video from the library and Bunny.net?')) {
                return;
            }

            var $row = $(this).closest('tr');
            var videoId = parseInt($row.data('video-id'), 10);

            ajaxPost('doa_admin_delete_video', 'admin_delete_video', {
                video_id: videoId
            }).done(function (response) {
                if (!response || !response.success) {
                    window.alert((response && response.data && response.data.message) || 'Could not delete video.');
                    return;
                }

                $row.fadeOut(250, function () {
                    $(this).remove();
                    adminVideos = adminVideos.filter(function (item) {
                        return item.id !== videoId;
                    });
                    filterAdminVideos();
                });
            });
        });
    }

    $(function () {
        initCategoryManagement();
        initUploadForm();
        initManagePage();
    });
}(jQuery));
