(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined') {
        return;
    }

    var libraryState = {
        category: 'all',
        search: '',
        page: 1
    };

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

    function catClass(color) {
        return 'dro-cat-' + (color || 'green');
    }

    function escapeHtml(text) {
        return $('<span>').text(text || '').html();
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

    function disableDemoHandlers() {
        $(document).off('click', '#dro-library-filters .dro-filter-btn');
        $(document).off('input', '#dro-library-search-input');
        $(document).off('submit', '#dro-library-search-form');
        $(document).off('click', '#dro-video-play-btn');
    }

    function renderCategoryFilters(categories) {
        var $filters = $('#dro-library-filters');

        if (!$filters.length) {
            return;
        }

        $filters.find('.dro-filter-btn:not([data-filter="all"])').remove();

        (categories || []).forEach(function (cat) {
            $filters.append(
                '<button type="button" class="dro-filter-btn" data-filter="' + escapeHtml(cat.slug) + '">' +
                    escapeHtml(cat.name) +
                '</button>'
            );
        });
    }

    function isAdminLibraryPage() {
        return $('[data-doa-admin-video-library="1"]').length > 0;
    }

    function isAdminVideoContext() {
        if ($('[data-doa-admin-page="1"]').length || $('.dro-admin-sidebar').length) {
            return true;
        }

        return !!(doaAcademy.pageKey && doaAcademy.pageKey.indexOf('admin_') === 0);
    }

    function getVideoCardUrl(video) {
        if (isAdminLibraryPage()) {
            var adminUrl = doaAcademy.pageUrls && doaAcademy.pageUrls.admin_single_video;

            if (adminUrl && adminUrl.indexOf('academy-admin-video') !== -1) {
                return adminUrl + (String(adminUrl).indexOf('?') >= 0 ? '&' : '?') + 'video_id=' + encodeURIComponent(video.id);
            }
        }

        return video.url;
    }

    function renderLibraryThumb(video) {
        if (!video.thumbnail) {
            return '<div class="dro-admin-video-thumb dro-admin-video-thumb-placeholder"><i class="fas fa-play"></i></div>';
        }

        return '<img src="' + escapeHtml(video.thumbnail) + '" alt="' + escapeHtml(video.title) + '" loading="lazy" class="dro-lib-thumb-img" onerror="this.classList.add(\'is-broken\');">';
    }

    function renderLibraryCard(video) {
        var cardUrl = getVideoCardUrl(video);
        var thumb = renderLibraryThumb(video);

        return (
            '<div class="col-xl-4 col-lg-4 col-md-6 col-12 dro-library-item" data-category="' + escapeHtml(video.category.slug) + '">' +
                '<a href="' + escapeHtml(cardUrl) + '" class="dro-lib-card">' +
                    '<div class="dro-lib-thumb">' +
                        thumb +
                        '<span class="dro-video-play-btn"><i class="fas fa-play"></i></span>' +
                        '<span class="dro-video-duration">' + escapeHtml(video.duration || '') + '</span>' +
                    '</div>' +
                    '<div class="dro-lib-body">' +
                        '<span class="dro-video-cat ' + catClass(video.category.color) + '">' + escapeHtml(video.category.name) + '</span>' +
                        '<h4 class="dro-lib-title">' + escapeHtml(video.title) + '</h4>' +
                        '<div class="dro-video-stats">' +
                            '<span><i class="far fa-eye"></i> ' + escapeHtml(video.views_label || '0') + '</span>' +
                            '<span><i class="far fa-comment"></i> ' + escapeHtml(String(video.comments_count || 0)) + '</span>' +
                            '<span><i class="far fa-thumbs-up"></i> ' + escapeHtml(String(video.likes_count || 0)) + '</span>' +
                        '</div>' +
                        '<span class="dro-lib-date"><i class="far fa-calendar-alt"></i> ' + escapeHtml(video.time_ago || '') + '</span>' +
                    '</div>' +
                '</a>' +
            '</div>'
        );
    }

    function renderPagination(pagination) {
        var $nav = $('.dro-library-pagination');

        if (!$nav.length) {
            return;
        }

        if (!pagination || pagination.pages <= 1) {
            $nav.hide();
            return;
        }

        var current = pagination.page;
        var pages = pagination.pages;
        var html = '<ul class="pagination justify-content-center">';

        html += '<li class="page-item' + (current <= 1 ? ' disabled' : '') + '">';
        html += current <= 1
            ? '<span class="page-link"><i class="fas fa-chevron-left"></i></span>'
            : '<a class="page-link" href="#" data-page="' + (current - 1) + '"><i class="fas fa-chevron-left"></i></a>';
        html += '</li>';

        for (var i = 1; i <= pages; i++) {
            if (i === current) {
                html += '<li class="page-item active"><span class="page-link">' + i + '</span></li>';
            } else {
                html += '<li class="page-item"><a class="page-link" href="#" data-page="' + i + '">' + i + '</a></li>';
            }
        }

        html += '<li class="page-item' + (current >= pages ? ' disabled' : '') + '">';
        html += current >= pages
            ? '<span class="page-link"><i class="fas fa-chevron-right"></i></span>'
            : '<a class="page-link" href="#" data-page="' + (current + 1) + '"><i class="fas fa-chevron-right"></i></a>';
        html += '</li>';

        html += '</ul>';
        $nav.html(html).show();
    }

    function loadLibrary() {
        var $grid = $('#dro-library-grid');

        if (!$grid.length) {
            return;
        }

        $grid.html('<div class="col-12 doa-content-loading"><p class="doa-admin-loading-note">Loading videos...</p></div>');

        if (isAdminLibraryPage()) {
            ajaxPost('doa_admin_get_videos', 'admin_videos').done(function (response) {
                if (!response || !response.success) {
                    return;
                }

                var data = response.data || {};
                var videos = (data.videos || []).filter(function (video) {
                    if (libraryState.category !== 'all' && video.category && video.category.slug !== libraryState.category) {
                        return false;
                    }

                    if (libraryState.search) {
                        return (video.title || '').toLowerCase().indexOf(libraryState.search.toLowerCase()) !== -1;
                    }

                    return video.status === 'published' || video.status === 'processing';
                });

                renderCategoryFilters(data.categories || []);
                $grid.empty();

                if (!videos.length) {
                    $('#dro-library-empty').fadeIn(200);
                    $('.dro-library-pagination').hide();
                    return;
                }

                $('#dro-library-empty').hide();
                videos.forEach(function (video) {
                    $grid.append(renderLibraryCard(video));
                });
                $('.dro-library-pagination').hide();
            });

            return;
        }

        ajaxPost('doa_get_video_library', 'video_library', {
            category: libraryState.category,
            search: libraryState.search,
            page: libraryState.page
        }).done(function (response) {
            if (!response || !response.success) {
                return;
            }

            var data = response.data || {};
            var videos = data.videos || [];

            renderCategoryFilters(data.categories || []);
            $grid.empty();

            if (!videos.length) {
                $('#dro-library-empty').fadeIn(200);
                $('.dro-library-pagination').hide();
                return;
            }

            $('#dro-library-empty').hide();
            videos.forEach(function (video) {
                $grid.append(renderLibraryCard(video));
            });

            renderPagination(data.pagination || {});
        });
    }

    function initLibraryPage() {
        if (!$('[data-doa-video-library="1"]').length) {
            return;
        }

        disableDemoHandlers();

        $(document).on('click', '#dro-library-filters .dro-filter-btn', function () {
            $('#dro-library-filters .dro-filter-btn').removeClass('active');
            $(this).addClass('active');
            libraryState.category = $(this).data('filter') || 'all';
            libraryState.page = 1;
            loadLibrary();
        });

        $(document).on('input', '#dro-library-search-input', function () {
            libraryState.search = $.trim($(this).val());
            libraryState.page = 1;
            loadLibrary();
        });

        $(document).on('submit', '#dro-library-search-form', function (e) {
            e.preventDefault();
            libraryState.search = $.trim($('#dro-library-search-input').val());
            libraryState.page = 1;
            loadLibrary();
        });

        $(document).on('click', '.dro-library-pagination .page-link[data-page]', function (e) {
            e.preventDefault();
            libraryState.page = parseInt($(this).data('page'), 10) || 1;
            loadLibrary();
            $('html, body').animate({ scrollTop: $('#dro-library-grid').offset().top - 120 }, 250);
        });

        loadLibrary();
    }

    function renderRelatedVideos(related) {
        var $panel = $('.dro-related-panel');

        if (!$panel.length) {
            return;
        }

        $panel.find('.dro-related-item').remove();

        (related || []).forEach(function (video) {
            var thumb = renderLibraryThumb(video);

            $panel.append(
                '<a href="' + escapeHtml(video.url) + '" class="dro-related-item">' +
                    '<div class="dro-related-thumb">' +
                        thumb +
                        '<span class="dro-video-duration">' + escapeHtml(video.duration || '') + '</span>' +
                    '</div>' +
                    '<div class="dro-related-info">' +
                        '<span class="dro-video-cat ' + catClass(video.category.color) + '">' + escapeHtml(video.category.name) + '</span>' +
                        '<h4>' + escapeHtml(video.title) + '</h4>' +
                    '</div>' +
                '</a>'
            );
        });
    }

    function trackView(videoId) {
        var key = 'doa_viewed_' + videoId;

        if (window.sessionStorage && sessionStorage.getItem(key)) {
            return;
        }

        ajaxPost('doa_track_video_view', 'track_view', {
            video_id: videoId
        }).done(function (response) {
            if (!response || !response.success) {
                return;
            }

            if (window.sessionStorage) {
                sessionStorage.setItem(key, '1');
            }

            $('#dro-video-view-count').text(response.data.views_label || response.data.views || 0);
        });
    }

    function loadSingleVideo() {
        var $main = $('[data-doa-single-video="1"]');

        if (!$main.length) {
            return;
        }

        disableDemoHandlers();

        var videoId = parseInt($main.data('doa-video-id'), 10) || 0;

        if (!videoId) {
            return;
        }

        var singleAction = isAdminVideoContext() ? 'doa_admin_get_single_video' : 'doa_get_single_video';
        var singleNonce = isAdminVideoContext() ? 'admin_single_video' : 'single_video';

        ajaxPost(singleAction, singleNonce, {
            video_id: videoId
        }).done(function (response) {
            if (!response || !response.success) {
                return;
            }

            var data = response.data || {};
            var video = data.video || {};
            var $iframe = $('#dro-video-embed iframe');

            document.title = (video.title || document.title) + ' — Dr Organics Academy';

            if (data.urls && data.urls.library) {
                $('.dro-video-back-link').attr('href', data.urls.library);
            }

            $('.dro-video-page-title').text(video.title || '');
            $('.dro-video-info-panel .dro-video-cat')
                .attr('class', 'dro-video-cat ' + catClass(video.category && video.category.color))
                .text((video.category && video.category.name) || '');

            $('.dro-video-page-meta').html(
                '<span><i class="far fa-calendar-alt"></i> Published ' + escapeHtml(video.published_label || '') + '</span>' +
                '<span><i class="far fa-clock"></i> ' + escapeHtml(video.duration || '') + '</span>' +
                '<span id="dro-video-comment-count"><i class="far fa-comment"></i> ' + escapeHtml(String(video.comments_count || 0)) + ' comments</span>'
            );

            $('#dro-video-view-count').text(video.views_label || '0');
            $('#dro-video-like-count').text(String(video.likes_count || 0));

            if (video.member_liked) {
                $('#dro-video-like-btn').addClass('dro-liked').find('i').removeClass('far').addClass('fas');
            } else {
                $('#dro-video-like-btn').removeClass('dro-liked').find('i').removeClass('fas').addClass('far');
            }

            $('.dro-video-desc-panel').html(
                '<h3 class="dro-panel-label">About this video</h3>' + (video.description_html || '<p>' + escapeHtml(video.description || '') + '</p>')
            );

            if (video.thumbnail) {
                $('#dro-video-poster').attr('src', video.thumbnail).attr('alt', video.title || '');
            }

            if ($iframe.length && video.embed_url) {
                $iframe.attr('data-src', video.embed_url).attr('title', video.title || '');
            }

            renderRelatedVideos(data.related || []);
            trackView(videoId);
        });

        $(document).on('click', '#dro-video-play-btn', function () {
            var $player = $('#dro-video-player');
            var $iframe = $('#dro-video-embed iframe');
            var src = $iframe.data('src') || $iframe.attr('src');

            if (src && !$iframe.attr('src')) {
                $iframe.attr('src', src);
            }

            $player.addClass('dro-is-playing');
        });

        $(document).on('click.doaVideoLike', '#dro-video-like-btn', function (e) {
            e.stopImmediatePropagation();

            var videoId = parseInt($main.data('doa-video-id'), 10) || 0;

            if (!videoId) {
                return;
            }

            ajaxPost('doa_toggle_video_like', 'toggle_like', {
                video_id: videoId
            }).done(function (response) {
                if (!response || !response.success) {
                    return;
                }

                var data = response.data || {};
                var $btn = $('#dro-video-like-btn');
                var $count = $('#dro-video-like-count');

                $count.text(String(data.likes_count || 0));

                if (data.liked) {
                    $btn.addClass('dro-liked').find('i').removeClass('far').addClass('fas');
                } else {
                    $btn.removeClass('dro-liked').find('i').removeClass('fas').addClass('far');
                }
            });
        });
    }

    $(function () {
        initLibraryPage();
        loadSingleVideo();
    });
}(jQuery));
