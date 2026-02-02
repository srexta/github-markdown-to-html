(function($) {
    'use strict';

    // File link click handler - load content via AJAX.
    $(document).on('click', '.ghmd-tree a[data-file]', function(e) {
        e.preventDefault();

        var $link      = $(this);
        var $container = $link.closest('.ghmd-container');
        var $content   = $container.find('.ghmd-content');
        var filepath   = $link.data('file');
        var repo       = $container.data('repo');
        var branch     = $container.data('branch');

        // Update active state.
        $container.find('.ghmd-tree .active').removeClass('active');
        $link.parent('li').addClass('active');

        // Show loading indicator.
        $content.html('<div class="ghmd-loading">Loading</div>');

        $.post(ghmd_ajax.ajax_url, {
            action:   'ghmd_browse',
            nonce:    ghmd_ajax.nonce,
            repo:     repo,
            branch:   branch,
            filepath: filepath
        }, function(response) {
            if (response.success) {
                // Server-side HTML is sanitized via wp_kses_post().
                $content.html(response.data.html);

                // Update URL for bookmarkability.
                var url = new URL(window.location);
                url.searchParams.set('ghmd_file', filepath);
                history.pushState(null, '', url);

                // Scroll content to top.
                $content.scrollTop(0);
            } else {
                $content.html($('<div class="ghmd-error">').text(response.data.message));
            }
        }).fail(function() {
            $content.html('<div class="ghmd-error">Failed to load file. Please try again.</div>');
        });
    });

    // Directory toggle click handler.
    $(document).on('click', '.ghmd-dir-toggle', function(e) {
        e.preventDefault();
        $(this).parent('li').toggleClass('open');
    });

    // Inline .md link click handler (links within rendered content).
    $(document).on('click', '.ghmd-rendered a[data-file]', function(e) {
        e.preventDefault();

        var filepath   = $(this).data('file');
        var $container = $(this).closest('.ghmd-container');

        // Find and click the matching tree link.
        var $treeLink = $container.find('.ghmd-tree a[data-file="' + filepath + '"]');

        if ($treeLink.length) {
            $treeLink.trigger('click');
        } else {
            // File might not be visible in tree yet; load directly.
            var $content = $container.find('.ghmd-content');
            var repo     = $container.data('repo');
            var branch   = $container.data('branch');

            $content.html('<div class="ghmd-loading">Loading</div>');

            $.post(ghmd_ajax.ajax_url, {
                action:   'ghmd_browse',
                nonce:    ghmd_ajax.nonce,
                repo:     repo,
                branch:   branch,
                filepath: filepath
            }, function(response) {
                if (response.success) {
                    // Server-side HTML is sanitized via wp_kses_post().
                    $content.html(response.data.html);
                    var url = new URL(window.location);
                    url.searchParams.set('ghmd_file', filepath);
                    history.pushState(null, '', url);
                    $content.scrollTop(0);
                } else {
                    $content.html($('<div class="ghmd-error">').text(response.data.message));
                }
            }).fail(function() {
                $content.html('<div class="ghmd-error">Failed to load file. Please try again.</div>');
            });
        }
    });

    // Handle browser back/forward for file navigation.
    $(window).on('popstate', function() {
        var url  = new URL(window.location);
        var file = url.searchParams.get('ghmd_file');

        if (file) {
            var $link = $('.ghmd-tree a[data-file="' + file + '"]');
            if ($link.length) {
                $link.trigger('click');
            }
        }
    });

})(jQuery);
