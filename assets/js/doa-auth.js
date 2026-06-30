(function ($) {
    'use strict';

    if (typeof doaAcademy === 'undefined') {
        return;
    }

    function getMessage(response) {
        if (response && response.data && response.data.message) {
            return response.data.message;
        }

        if (response && response.message) {
            return response.message;
        }

        return 'Something went wrong. Please try again.';
    }

    function getRedirect(response) {
        if (response && response.data && response.data.redirect) {
            return response.data.redirect;
        }

        return '';
    }

    function setButtonLoading($btn, loading) {
        if (!$btn || !$btn.length) {
            return;
        }

        if (loading) {
            $btn.data('doa-original-html', $btn.html());
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> Please wait…');
            return;
        }

        var original = $btn.data('doa-original-html');
        if (original) {
            $btn.html(original);
        }

        $btn.prop('disabled', false);
    }

    function postAuth(action, $form, $btn) {
        var data = $form.serializeArray();

        data.push({ name: 'action', value: action });

        setButtonLoading($btn, true);

        return $.ajax({
            url: doaAcademy.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            data: $.param(data)
        }).always(function () {
            setButtonLoading($btn, false);
        });
    }

    function bindLogin() {
        var $form = $('.dro-login-form');

        if (!$form.length) {
            return;
        }

        $form.off('submit').on('submit.doaAuth', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            var $btn = $form.find('button[type="submit"]').first();

            if (window.dro && typeof window.dro.hideLoginError === 'function') {
                window.dro.hideLoginError();
            }

            postAuth('doa_login', $form, $btn).done(function (response) {
                if (!response.success) {
                    if (window.dro && typeof window.dro.showLoginError === 'function') {
                        window.dro.showLoginError(getMessage(response));
                    }
                    return;
                }

                window.location.href = getRedirect(response) || doaAcademy.redirects.dashboard;
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                if (window.dro && typeof window.dro.showLoginError === 'function') {
                    window.dro.showLoginError(getMessage(response));
                }
            });
        });
    }

    function bindRegister() {
        var $form = $('.dro-register-form');

        $(document).off('submit', '.dro-register-form');

        if (!$form.length) {
            return;
        }

        $form.off('submit').on('submit.doaAuth', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            var pass = $.trim($form.find('[name="password"]').val());
            var confirm = $.trim($form.find('[name="confirm_password"]').val());
            var terms = $form.find('[name="terms"]').is(':checked');
            var $btn = $form.find('button[type="submit"]').first();

            if (pass !== confirm) {
                if (window.dro && typeof window.dro.showRegisterError === 'function') {
                    window.dro.showRegisterError('Passwords do not match. Please try again.');
                }
                return;
            }

            if (!terms) {
                if (window.dro && typeof window.dro.showRegisterError === 'function') {
                    window.dro.showRegisterError('Please agree to the Terms & Conditions to continue.');
                }
                return;
            }

            postAuth('doa_register', $form, $btn).done(function (response) {
                if (!response.success) {
                    if (window.dro && typeof window.dro.showRegisterError === 'function') {
                        window.dro.showRegisterError(getMessage(response));
                    }
                    return;
                }

                if (window.dro && typeof window.dro.showRegisterSuccess === 'function') {
                    window.dro.showRegisterSuccess(getMessage(response));
                }

                window.setTimeout(function () {
                    window.location.href = getRedirect(response) || doaAcademy.redirects.dashboard;
                }, 900);
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                if (window.dro && typeof window.dro.showRegisterError === 'function') {
                    window.dro.showRegisterError(getMessage(response));
                }
            });
        });
    }

    function bindForgotPassword() {
        var $form = $('#dro-fp-form');

        if (!$form.length) {
            return;
        }

        $form.off('submit').on('submit.doaAuth', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            var email = $.trim($('#dro-fp-email-input').val());
            var $btn = $form.find('button[type="submit"]').first();

            if (!email || !/\S+@\S+\.\S+/.test(email)) {
                $('.dro-fp-error').fadeIn(300);
                return;
            }

            $('.dro-fp-error').hide();

            postAuth('doa_forgot_password', $form, $btn).done(function (response) {
                if (!response.success) {
                    $('.dro-fp-error').find('span').text(getMessage(response));
                    $('.dro-fp-error').fadeIn(300);
                    return;
                }

                var sentEmail = (response.data && response.data.email) ? response.data.email : email;
                $('#dro-sent-email').text(sentEmail);

                $('#dro-screen-email').fadeOut(250, function () {
                    $('#dro-screen-sent').fadeIn(300);
                });
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                $('.dro-fp-error').find('span').text(getMessage(response));
                $('.dro-fp-error').fadeIn(300);
            });
        });

        $(document).off('click.doaAuth', '#dro-resend-link').on('click.doaAuth', '#dro-resend-link', function (e) {
            e.preventDefault();
            $('#dro-screen-sent').fadeOut(250, function () {
                $('#dro-screen-email').fadeIn(300);
            });
        });
    }

    function bindResetPassword() {
        var $form = $('#dro-reset-form');

        if (!$form.length) {
            return;
        }

        $(document).off('submit', '#dro-reset-form');

        if ($form.is('[data-doa-invalid-token="1"]')) {
            $form.find('button[type="submit"]').prop('disabled', true);
            return;
        }

        $form.off('submit').on('submit.doaAuth', function (e) {
            e.preventDefault();
            e.stopImmediatePropagation();

            var pass = $('#dro-new-password').val();
            var confirm = $('#dro-confirm-password').val();
            var $btn = $form.find('button[type="submit"]').first();

            if (pass !== confirm) {
                $('.dro-fp-error').find('span').text('Passwords do not match. Please try again.');
                $('.dro-fp-error').fadeIn(300);
                return;
            }

            if (pass.length < 8) {
                $('.dro-fp-error').find('span').text('Password must be at least 8 characters.');
                $('.dro-fp-error').fadeIn(300);
                return;
            }

            $('.dro-fp-error').hide();

            postAuth('doa_reset_password', $form, $btn).done(function (response) {
                if (!response.success) {
                    $('.dro-fp-error').find('span').text(getMessage(response));
                    $('.dro-fp-error').fadeIn(300);
                    return;
                }

                $('.dro-reset-success').fadeIn(300);

                window.setTimeout(function () {
                    window.location.href = getRedirect(response) || doaAcademy.redirects.login;
                }, 1500);
            }).fail(function (xhr) {
                var response = xhr.responseJSON || {};
                $('.dro-fp-error').find('span').text(getMessage(response));
                $('.dro-fp-error').fadeIn(300);
            });
        });
    }

    function bindPasswordToggle() {
        $(document).on('click', '.dro-password-toggle', function () {
            var $btn = $(this);
            var $field = $btn.closest('.dro-password-field');
            var $input = $field.find('input').first();
            var isHidden = $input.attr('type') === 'password';

            $input.attr('type', isHidden ? 'text' : 'password');
            $btn.attr('aria-pressed', isHidden ? 'true' : 'false');
            $btn.attr('aria-label', isHidden ? 'Hide password' : 'Show password');
            $btn.find('i').toggleClass('fa-eye fa-eye-slash');
        });
    }

    $(function () {
        bindLogin();
        bindRegister();
        bindForgotPassword();
        bindResetPassword();
        bindPasswordToggle();
    });
}(jQuery));
