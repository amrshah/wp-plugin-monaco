/**
 * API Client for WordPress REST API
 *
 * @package WP_Monaco_Editor
 */

(function($) {
    'use strict';

    window.WPMonacoAPI = {
        /**
         * Make API request
         */
        request: function(action, params, method) {
            method = method || 'GET';
            
            var url = wpMonacoConfig.apiUrl + '/' + action;
            
            var ajaxParams = {
                url: url,
                method: method,
                beforeSend: function(xhr) {
                    xhr.setRequestHeader('X-WP-Nonce', wpMonacoConfig.nonce);
                }
            };
            
            if (method === 'GET') {
                ajaxParams.data = params;
            } else {
                ajaxParams.data = JSON.stringify(params);
                ajaxParams.contentType = 'application/json';
            }
            
            return $.ajax(ajaxParams);
        },

        /**
         * List directory contents
         */
        list: function(path) {
            return this.request('list', { path: path });
        },

        /**
         * Read file contents
         */
        read: function(path) {
            return this.request('read', { path: path });
        },

        /**
         * Write file contents
         */
        write: function(path, content, encoding) {
            return this.request('write', {
                path: path,
                content: content,
                encoding: encoding || 'base64'
            }, 'POST');
        },

        /**
         * Delete file or folder
         */
        delete: function(path) {
            if (!wpMonacoConfig.allowedOperations.delete) {
                return $.Deferred().reject({ message: 'Delete operation is not allowed' });
            }
            return this.request('delete', { path: path }, 'POST');
        },

        /**
         * Create directory
         */
        mkdir: function(path) {
            if (!wpMonacoConfig.allowedOperations.mkdir) {
                return $.Deferred().reject({ message: 'Create directory operation is not allowed' });
            }
            return this.request('mkdir', { path: path }, 'POST');
        },

        /**
         * Rename file or folder
         */
        rename: function(from, to) {
            if (!wpMonacoConfig.allowedOperations.rename) {
                return $.Deferred().reject({ message: 'Rename operation is not allowed' });
            }
            return this.request('rename', { from: from, to: to }, 'POST');
        },

        /**
         * Get file stats
         */
        stat: function(path) {
            return this.request('stat', { path: path });
        },

        /**
         * Show error notification
         */
        showError: function(message) {
            var notice = $('<div class="notice notice-error is-dismissible"><p>' + message + '</p></div>');
            $('.wp-monaco-wrap').prepend(notice);
            
            setTimeout(function() {
                notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 5000);
        },

        /**
         * Show success notification
         */
        showSuccess: function(message) {
            var notice = $('<div class="notice notice-success is-dismissible"><p>' + message + '</p></div>');
            $('.wp-monaco-wrap').prepend(notice);
            
            setTimeout(function() {
                notice.fadeOut(function() {
                    $(this).remove();
                });
            }, 3000);
        }
    };

})(jQuery);
