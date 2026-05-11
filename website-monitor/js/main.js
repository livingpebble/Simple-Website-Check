/**
 * 网站监测系统 - 主JavaScript文件
 * PHP 5.6+ 兼容版本,使用原生JavaScript
 */

(function() {
    'use strict';

    var MonitorApp = {
        init: function() {
            this.bindEvents();
            this.initConfirmDelete();
        },

        bindEvents: function() {
            var self = this;

            document.addEventListener('click', function(e) {
                var target = e.target;

                if (target.classList.contains('btn-check')) {
                    e.preventDefault();
                    self.handleCheck(target);
                }

                if (target.classList.contains('btn-test-mail')) {
                    e.preventDefault();
                    self.handleTestMail(target);
                }

                if (target.classList.contains('btn-check-all')) {
                    e.preventDefault();
                    self.handleCheckAll(target);
                }

                if (target.classList.contains('btn-delete')) {
                    self.handleDelete(target, e);
                }
            });

            var forms = document.querySelectorAll('form');
            for (var i = 0; i < forms.length; i++) {
                forms[i].addEventListener('submit', function(e) {
                    if (this.classList.contains('ajax-form')) {
                        e.preventDefault();
                        self.handleFormSubmit(this);
                    }
                });
            }
        },

        ajax: function(url, method, data, callback) {
            var self = this;
            var xhr = new XMLHttpRequest();
            var isFormData = data instanceof FormData;

            xhr.open(method, url, true);
            xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');

            xhr.onload = function() {
                if (xhr.status >= 200 && xhr.status < 300) {
                    try {
                        var response = JSON.parse(xhr.responseText);
                        if (callback) callback(response);
                    } catch (e) {
                        console.error('JSON parse error:', e);
                    }
                } else {
                    console.error('Request failed:', xhr.status);
                }
            };

            xhr.onerror = function() {
                console.error('Network error');
            };

            if (method === 'GET') {
                xhr.send();
            } else {
                if (isFormData) {
                    xhr.send(data);
                } else {
                    var formData = new FormData();
                    for (var key in data) {
                        if (data.hasOwnProperty(key)) {
                            formData.append(key, data[key]);
                        }
                    }
                    xhr.send(formData);
                }
            }
        },

        handleCheck: function(button) {
            var websiteId = button.getAttribute('data-id');
            var self = this;

            button.disabled = true;
            button.innerHTML = '<span>检测中...</span>';

            var url = 'api/check.php?id=' + websiteId;

            this.ajax(url, 'GET', {}, function(response) {
                button.disabled = false;
                button.innerHTML = '检测';

                if (response.success) {
                    alert('检测完成!\n状态码: ' + (response.data.status_code || 'N/A') + 
                          '\n响应时间: ' + (response.data.response_time || 'N/A') + '秒');
                    window.location.reload();
                } else {
                    alert('检测失败: ' + (response.message || '未知错误'));
                }
            });
        },

        handleTestMail: function(button) {
            var emailInput = document.getElementById('test_email');
            var email = emailInput ? emailInput.value : prompt('请输入测试邮箱地址:');

            if (!email) return;

            var self = this;
            button.disabled = true;
            button.innerHTML = '<span>发送中...</span>';

            this.ajax('api/test_mail.php', 'POST', {email: email}, function(response) {
                button.disabled = false;
                button.innerHTML = '发送测试邮件';

                if (response.success) {
                    alert('测试邮件发送成功!请检查邮箱。');
                } else {
                    alert('发送失败: ' + (response.message || '未知错误'));
                }
            });
        },

        handleCheckAll: function(button) {
            if (!confirm('确定要检测所有网站吗?这可能需要一些时间。')) {
                return;
            }

            var self = this;
            button.disabled = true;
            button.innerHTML = '<span>检测中...</span>';

            this.ajax('api/check.php', 'GET', {}, function(response) {
                button.disabled = false;
                button.innerHTML = '立即检测所有网站';

                if (response.success) {
                    alert('检测完成!\n成功: ' + response.data.success + 
                          '\n失败: ' + response.data.failed);
                    window.location.reload();
                } else {
                    alert('检测失败: ' + (response.message || '未知错误'));
                }
            });
        },

        handleDelete: function(button, e) {
            var name = button.getAttribute('data-name') || '该项';
            
            if (!confirm('确定要删除 ' + name + ' 吗?此操作不可恢复。')) {
                e.preventDefault();
                return false;
            }
        },

        handleFormSubmit: function(form) {
            var url = form.action || window.location.href;
            var method = form.method || 'POST';
            var formData = new FormData(form);

            this.ajax(url, method, formData, function(response) {
                if (response.success) {
                    alert(response.message || '操作成功');
                    if (response.redirect) {
                        window.location.href = response.redirect;
                    } else {
                        window.location.reload();
                    }
                } else {
                    alert(response.message || '操作失败');
                }
            });
        },

        initConfirmDelete: function() {
            var self = this;
            document.addEventListener('click', function(e) {
                if (e.target.hasAttribute('data-confirm')) {
                    var message = e.target.getAttribute('data-confirm') || '确定要执行此操作吗?';
                    if (!confirm(message)) {
                        e.preventDefault();
                        return false;
                    }
                }
            });
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        MonitorApp.init();
    });

    window.MonitorApp = MonitorApp;

})();
