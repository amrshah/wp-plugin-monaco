/**
 * File Explorer Component
 *
 * @package WP_Monaco_Editor
 */

(function ($) {
    'use strict';

    window.WPMonacoFileExplorer = {
        currentPath: '',
        selectedFile: null,

        /**
         * Initialize file explorer
         */
        init: function () {
            console.log('WP Monaco File Explorer initializing...');
            console.log('Config:', wpMonacoConfig);
            this.bindEvents();
            this.loadAllowedFolders();
        },

        /**
         * Load allowed folders
         */
        loadAllowedFolders: function () {
            var self = this;
            var $tree = $('#wp-monaco-file-tree');

            console.log('Loading allowed folders...');

            // Clear existing content (including loading spinner)
            $tree.empty();

            // Check if config is available
            if (typeof wpMonacoConfig === 'undefined') {
                console.error('wpMonacoConfig is not defined!');
                $tree.html('<div class="wp-monaco-error"><p>Configuration error. Please refresh the page.</p></div>');
                return;
            }

            if (!wpMonacoConfig.allowedFolders || wpMonacoConfig.allowedFolders.length === 0) {
                console.warn('No allowed folders configured');
                $tree.html('<div class="wp-monaco-no-folders"><p>No folders configured. Please configure allowed folders in <a href="admin.php?page=wp-monaco-settings">Settings</a>.</p></div>');
                return;
            }

            console.log('Allowed folders:', wpMonacoConfig.allowedFolders);

            var $list = $('<ul class="wp-monaco-folder-list"></ul>');

            wpMonacoConfig.allowedFolders.forEach(function (folder) {
                var $item = $('<li class="wp-monaco-folder-item" data-path="' + folder + '">' +
                    '<span class="wp-monaco-folder-toggle dashicons dashicons-arrow-right"></span>' +
                    '<span class="wp-monaco-folder-icon dashicons dashicons-category"></span>' +
                    '<span class="wp-monaco-folder-name">' + folder + '</span>' +
                    '<ul class="wp-monaco-folder-children"></ul>' +
                    '</li>');

                $list.append($item);
            });

            $tree.append($list);
            console.log('File explorer loaded successfully');
        },

        /**
         * Bind events
         */
        bindEvents: function () {
            var self = this;

            // Toggle folder
            $(document).on('click', '.wp-monaco-folder-toggle', function (e) {
                e.stopPropagation();
                var $item = $(this).closest('.wp-monaco-folder-item');
                self.toggleFolder($item);
            });

            // Select file
            $(document).on('click', '.wp-monaco-file-item', function () {
                var path = $(this).data('path');
                self.selectFile(path);
            });

            // Refresh button
            $('.wp-monaco-refresh').on('click', function () {
                self.loadAllowedFolders();
            });

            // Context menu (future enhancement)
            $(document).on('contextmenu', '.wp-monaco-folder-item, .wp-monaco-file-item', function (e) {
                e.preventDefault();
                // TODO: Show context menu
            });
        },

        /**
         * Toggle folder open/closed
         */
        toggleFolder: function ($item) {
            var self = this;
            var $toggle = $item.find('> .wp-monaco-folder-toggle');
            var $children = $item.find('> .wp-monaco-folder-children');
            var path = $item.data('path');

            if ($item.hasClass('open')) {
                $item.removeClass('open');
                $toggle.removeClass('dashicons-arrow-down').addClass('dashicons-arrow-right');
                $children.slideUp(200);
            } else {
                $item.addClass('open');
                $toggle.removeClass('dashicons-arrow-right').addClass('dashicons-arrow-down');

                if ($children.children().length === 0) {
                    $children.html('<li class="wp-monaco-loading"><span class="spinner is-active"></span></li>');
                    $children.show();

                    console.log('Loading folder:', path);

                    WPMonacoAPI.list(path).done(function (items) {
                        console.log('Folder loaded:', path, items);
                        self.renderFolderContents($children, items, path);
                    }).fail(function (error) {
                        console.error('Failed to load folder:', path, error);
                        $children.html('<li class="wp-monaco-error">Error loading folder</li>');
                        WPMonacoAPI.showError(error.responseJSON ? error.responseJSON.message : 'Failed to load folder');
                    });
                } else {
                    $children.slideDown(200);
                }
            }
        },

        /**
         * Render folder contents
         */
        renderFolderContents: function ($container, items, basePath) {
            $container.empty();

            if (items.length === 0) {
                $container.html('<li class="wp-monaco-empty">Empty folder</li>');
                return;
            }

            // Sort: folders first, then files
            items.sort(function (a, b) {
                if (a.is_dir && !b.is_dir) return -1;
                if (!a.is_dir && b.is_dir) return 1;
                return a.name.localeCompare(b.name);
            });

            items.forEach(function (item) {
                var itemPath = basePath + '/' + item.name;

                if (item.is_dir) {
                    var $folder = $('<li class="wp-monaco-folder-item" data-path="' + itemPath + '">' +
                        '<span class="wp-monaco-folder-toggle dashicons dashicons-arrow-right"></span>' +
                        '<span class="wp-monaco-folder-icon dashicons dashicons-category"></span>' +
                        '<span class="wp-monaco-folder-name">' + item.name + '</span>' +
                        '<ul class="wp-monaco-folder-children"></ul>' +
                        '</li>');
                    $container.append($folder);
                } else {
                    var icon = 'dashicons-media-text';
                    var ext = item.name.split('.').pop().toLowerCase();

                    if (['php', 'js', 'css', 'html', 'json'].indexOf(ext) !== -1) {
                        icon = 'dashicons-media-code';
                    } else if (['jpg', 'jpeg', 'png', 'gif', 'svg', 'webp'].indexOf(ext) !== -1) {
                        icon = 'dashicons-format-image';
                    }

                    var $file = $('<li class="wp-monaco-file-item" data-path="' + itemPath + '">' +
                        '<span class="wp-monaco-file-icon dashicons ' + icon + '"></span>' +
                        '<span class="wp-monaco-file-name">' + item.name + '</span>' +
                        '</li>');
                    $container.append($file);
                }
            });
        },

        /**
         * Select file
         */
        selectFile: function (path) {
            this.selectedFile = path;

            // Update UI
            $('.wp-monaco-file-item').removeClass('selected');
            $('.wp-monaco-file-item[data-path="' + path + '"]').addClass('selected');

            // Trigger file open event
            $(document).trigger('wp-monaco-open-file', [path]);
        }
    };

    // Initialize on document ready
    $(document).ready(function () {
        console.log('Document ready, initializing file explorer...');
        WPMonacoFileExplorer.init();
    });

})(jQuery);
