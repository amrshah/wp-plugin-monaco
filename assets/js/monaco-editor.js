/**
 * Monaco Editor Integration
 *
 * @package WP_Monaco_Editor
 */

(function ($) {
    'use strict';

    window.WPMonacoEditor = {
        editor: null,
        openTabs: {},
        activeTab: null,
        autoSaveTimers: {},

        /**
         * Initialize Monaco Editor
         */
        init: function () {
            var self = this;

            // Load Monaco Editor
            require.config({
                paths: {
                    'vs': 'https://cdn.jsdelivr.net/npm/monaco-editor@0.45.0/min/vs'
                }
            });

            require(['vs/editor/editor.main'], function () {
                self.createEditor();
                self.bindEvents();
            });
        },

        /**
         * Create Monaco Editor instance
         */
        createEditor: function () {
            var self = this;

            this.editor = monaco.editor.create(document.getElementById('wp-monaco-editor-container'), {
                value: '',
                language: 'plaintext',
                theme: wpMonacoConfig.theme || 'vs-dark',
                fontSize: wpMonacoConfig.fontSize || 14,
                automaticLayout: true,
                minimap: {
                    enabled: true
                },
                scrollBeyondLastLine: false,
                wordWrap: 'on',
                lineNumbers: 'on',
                renderWhitespace: 'selection',
                tabSize: 4,
                insertSpaces: false
            });

            // Update cursor position
            this.editor.onDidChangeCursorPosition(function (e) {
                $('#wp-monaco-cursor-position').text('Ln ' + e.position.lineNumber + ', Col ' + e.position.column);
            });

            // Auto-save on content change
            this.editor.onDidChangeModelContent(function () {
                if (wpMonacoConfig.autoSave && self.activeTab) {
                    self.scheduleAutoSave(self.activeTab);
                }
            });
        },

        /**
         * Bind events
         */
        bindEvents: function () {
            var self = this;

            // Open file event
            $(document).on('wp-monaco-open-file', function (e, path) {
                self.openFile(path);
            });

            // Tab click
            $(document).on('click', '.wp-monaco-tab', function () {
                var path = $(this).data('path');
                self.switchTab(path);
            });

            // Close tab
            $(document).on('click', '.wp-monaco-tab-close', function (e) {
                e.stopPropagation();
                var path = $(this).closest('.wp-monaco-tab').data('path');
                self.closeTab(path);
            });

            // Save shortcut (Ctrl+S / Cmd+S)
            this.editor.addCommand(monaco.KeyMod.CtrlCmd | monaco.KeyCode.KeyS, function () {
                if (self.activeTab) {
                    self.saveFile(self.activeTab);
                }
            });
        },

        /**
         * Open file
         */
        openFile: function (path) {
            var self = this;

            // If already open, just switch to it
            if (this.openTabs[path]) {
                this.switchTab(path);
                return;
            }

            // Load file
            WPMonacoAPI.read(path).done(function (response) {
                // Decode content
                var content = atob(response.content);

                // Detect language
                var language = self.detectLanguage(path);

                // Create model
                var model = monaco.editor.createModel(content, language);

                // Store tab info
                self.openTabs[path] = {
                    path: path,
                    model: model,
                    originalContent: content,
                    modified: false
                };

                // Add tab to UI
                self.addTab(path);

                // Switch to new tab
                self.switchTab(path);

                // Hide welcome message
                $('.wp-monaco-welcome').hide();

            }).fail(function (error) {
                WPMonacoAPI.showError(error.responseJSON ? error.responseJSON.message : 'Failed to open file');
            });
        },

        /**
         * Add tab to UI
         */
        addTab: function (path) {
            var fileName = path.split('/').pop();
            var $tab = $('<div class="wp-monaco-tab" data-path="' + path + '">' +
                '<span class="wp-monaco-tab-name">' + fileName + '</span>' +
                '<span class="wp-monaco-tab-close dashicons dashicons-no-alt"></span>' +
                '</div>');

            $('#wp-monaco-tabs').append($tab);
        },

        /**
         * Switch to tab
         */
        switchTab: function (path) {
            if (!this.openTabs[path]) return;

            this.activeTab = path;

            // Update UI
            $('.wp-monaco-tab').removeClass('active');
            $('.wp-monaco-tab[data-path="' + path + '"]').addClass('active');

            // Set model
            this.editor.setModel(this.openTabs[path].model);

            // Update file info
            var fileName = path.split('/').pop();
            var language = this.detectLanguage(path);
            $('#wp-monaco-file-info').text(fileName + ' (' + language + ')');

            // Focus editor
            this.editor.focus();
        },

        /**
         * Close tab
         */
        closeTab: function (path) {
            if (!this.openTabs[path]) return;

            var tab = this.openTabs[path];

            // Check if modified
            if (tab.modified) {
                if (!confirm('File has unsaved changes. Close anyway?')) {
                    return;
                }
            }

            // Dispose model
            tab.model.dispose();

            // Remove from tabs
            delete this.openTabs[path];

            // Remove from UI
            $('.wp-monaco-tab[data-path="' + path + '"]').remove();

            // If this was active tab, switch to another
            if (this.activeTab === path) {
                var remainingTabs = Object.keys(this.openTabs);
                if (remainingTabs.length > 0) {
                    this.switchTab(remainingTabs[0]);
                } else {
                    this.activeTab = null;
                    this.editor.setModel(null);
                    $('#wp-monaco-file-info').text('');
                    $('.wp-monaco-welcome').show();
                }
            }
        },

        /**
         * Save file
         */
        saveFile: function (path) {
            var self = this;

            if (!this.openTabs[path]) return;

            var tab = this.openTabs[path];
            var content = tab.model.getValue();

            // Encode to base64
            var encoded = btoa(unescape(encodeURIComponent(content)));

            WPMonacoAPI.write(path, encoded, 'base64').done(function () {
                tab.originalContent = content;
                tab.modified = false;

                // Update tab UI
                $('.wp-monaco-tab[data-path="' + path + '"]').removeClass('modified');

                WPMonacoAPI.showSuccess('File saved successfully');

            }).fail(function (error) {
                WPMonacoAPI.showError(error.responseJSON ? error.responseJSON.message : 'Failed to save file');
            });
        },

        /**
         * Schedule auto-save
         */
        scheduleAutoSave: function (path) {
            var self = this;

            // Clear existing timer
            if (this.autoSaveTimers[path]) {
                clearTimeout(this.autoSaveTimers[path]);
            }

            // Mark as modified
            if (this.openTabs[path]) {
                var currentContent = this.openTabs[path].model.getValue();
                var isModified = currentContent !== this.openTabs[path].originalContent;

                this.openTabs[path].modified = isModified;

                if (isModified) {
                    $('.wp-monaco-tab[data-path="' + path + '"]').addClass('modified');
                } else {
                    $('.wp-monaco-tab[data-path="' + path + '"]').removeClass('modified');
                }
            }

            // Schedule save
            this.autoSaveTimers[path] = setTimeout(function () {
                if (self.openTabs[path] && self.openTabs[path].modified) {
                    self.saveFile(path);
                }
            }, wpMonacoConfig.autoSaveDelay || 1000);
        },

        /**
         * Detect language from file extension
         */
        detectLanguage: function (path) {
            var ext = path.split('.').pop().toLowerCase();

            var languageMap = {
                'php': 'php',
                'js': 'javascript',
                'jsx': 'javascript',
                'ts': 'typescript',
                'tsx': 'typescript',
                'css': 'css',
                'scss': 'scss',
                'sass': 'sass',
                'less': 'less',
                'html': 'html',
                'htm': 'html',
                'xml': 'xml',
                'json': 'json',
                'md': 'markdown',
                'sql': 'sql',
                'py': 'python',
                'rb': 'ruby',
                'java': 'java',
                'c': 'c',
                'cpp': 'cpp',
                'cs': 'csharp',
                'go': 'go',
                'rs': 'rust',
                'sh': 'shell',
                'bash': 'shell',
                'yaml': 'yaml',
                'yml': 'yaml',
                'txt': 'plaintext'
            };

            return languageMap[ext] || 'plaintext';
        }
    };

    // Initialize on document ready
    $(document).ready(function () {
        WPMonacoEditor.init();
    });

})(jQuery);
