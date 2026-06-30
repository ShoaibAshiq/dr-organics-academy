(function ($) {
    'use strict';

    var LOG_PREFIX = '[DOA Checkout]';
    var SQUARE_WAIT_MS = 15000;

    if (typeof doaAcademy === 'undefined') {
        console.error(LOG_PREFIX, 'doaAcademy config is missing. Plugin scripts may not have loaded.');
        return;
    }

    var squareCard = null;
    var squareCardInitPromise = null;
    var paymentInProgress = false;
    var paymentCompleted = false;

    function logCheckout(message, data) {
        if (typeof data !== 'undefined') {
            console.log(LOG_PREFIX, message, data);
            return;
        }

        console.log(LOG_PREFIX, message);
    }

    function logCheckoutError(message, data) {
        if (typeof data !== 'undefined') {
            console.error(LOG_PREFIX, message, data);
            return;
        }

        console.error(LOG_PREFIX, message);
    }

    function maskValue(value) {
        var text = String(value || '');

        if (!text) {
            return '(missing)';
        }

        if (text.length <= 8) {
            return text.slice(0, 2) + '…';
        }

        return text.slice(0, 6) + '…' + text.slice(-4);
    }

    function getSquareConfig() {
        return doaAcademy.squarePayments || {};
    }

    function getSquareDebugSummary() {
        var config = getSquareConfig();
        var debug = config.debug || {};

        return {
            enabled: !!config.enabled,
            environment: config.environment || '(missing)',
            applicationId: maskValue(config.applicationId),
            locationId: maskValue(config.locationId),
            scriptUrl: config.scriptUrl || '(missing)',
            squareGlobalLoaded: !!window.Square,
            squareScriptTagFound: !!findSquareScript(),
            fakePayments: !!doaAcademy.fakePayments,
            isLoggedIn: !!doaAcademy.isLoggedIn,
            accessState: doaAcademy.accessState || '(unknown)',
            hasSquarePaymentNonce: !!(doaAcademy.nonces && doaAcademy.nonces.square_payment),
            serverDebug: debug
        };
    }

    function logSquareDiagnostics(context) {
        logCheckout('Square diagnostics (' + context + ')', getSquareDebugSummary());
    }

    function validateSquareConfig(context) {
        var config = getSquareConfig();
        var issues = [];

        if (!config.enabled) {
            issues.push('Square checkout is disabled on the server (paymentsReady=false).');
        }

        if (!config.applicationId) {
            issues.push('Application ID is missing in WordPress → Settings → Square.');
        }

        if (!config.locationId) {
            issues.push('Location ID is missing in WordPress → Settings → Square.');
        }

        if (!config.scriptUrl) {
            issues.push('Square script URL was not provided to the browser.');
        }

        if (!doaAcademy.isLoggedIn) {
            issues.push('You are not logged in. Log in first, then click Subscribe Now.');
        } else if (!doaAcademy.nonces || !doaAcademy.nonces.square_payment) {
            issues.push('Square payment security nonce is missing. Hard refresh while logged in.');
        }

        if (config.environment === 'sandbox' && config.applicationId && config.applicationId.indexOf('sandbox-') !== 0) {
            issues.push('Environment is Sandbox but Application ID does not look like a sandbox ID.');
        }

        if (config.environment === 'production' && config.applicationId && config.applicationId.indexOf('sandbox-') === 0) {
            issues.push('Environment is Production but Application ID looks like a sandbox ID.');
        }

        if (issues.length) {
            logCheckoutError('Square config issues (' + context + ')', issues);
        } else {
            logCheckout('Square config looks complete (' + context + ')');
        }

        return issues;
    }

    function isFakeCheckout() {
        return !!doaAcademy.fakePayments;
    }

    function isSquareCheckout() {
        return !!(doaAcademy.squarePayments && doaAcademy.squarePayments.enabled);
    }

    function isCheckoutEnabled() {
        return isFakeCheckout() || isSquareCheckout();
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

    function showPaymentError(message) {
        var $error = $('#dro-payment-error');

        if (!$error.length) {
            window.alert(message);
            return;
        }

        $error.find('span').text(message);
        $error.fadeIn(200, function () {
            try {
                $error[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            } catch (e) {
                // scrollIntoView not supported in all browsers.
            }
        });
    }

    function hidePaymentError() {
        $('#dro-payment-error').hide();
    }

    function hidePaymentSuccess() {
        var $success = $('#dro-payment-success');

        if ($success.length) {
            $success.hide();
            $success.find('.dro-checkmark').removeClass('dro-checkmark-animate');
        }
    }

    function resetPaymentModalContent() {
        $('#dro-payment-checkout').show();
        hidePaymentSuccess();
        hidePaymentError();
    }

    function lockPaymentModal() {
        paymentInProgress = true;
        $('#dro-payment-modal .dro-payment-modal-close').hide();
        $('#dro-payment-modal .dro-payment-modal-btns [data-dismiss="modal"]').prop('disabled', true);
    }

    function unlockPaymentModal() {
        paymentInProgress = false;
        $('#dro-payment-modal .dro-payment-modal-btns [data-dismiss="modal"]').prop('disabled', false);

        if (!paymentCompleted) {
            $('#dro-payment-modal .dro-payment-modal-close').show();
        }
    }

    function showPaymentSuccess(message, redirectUrl) {
        var $modal = $('#dro-payment-modal');
        var destination = redirectUrl || doaAcademy.redirects.dashboard;

        paymentCompleted = true;
        paymentInProgress = false;
        hidePaymentError();
        $('#dro-payment-checkout').hide();
        $modal.find('.dro-payment-modal-close').hide();

        var $success = $('#dro-payment-success');

        if (!$success.length) {
            window.alert(message || 'Payment successful!');
            window.setTimeout(function () {
                window.location.href = destination;
            }, 400);
            return;
        }

        $success.find('.dro-payment-success-message').text(
            message || 'Payment successful! Welcome to the Academy.'
        );
        $success.show();

        if (!$modal.hasClass('show')) {
            $modal.modal('show');
        }

        window.setTimeout(function () {
            $success.find('.dro-checkmark').addClass('dro-checkmark-animate');
        }, 50);

        window.setTimeout(function () {
            window.location.href = destination;
        }, 2600);
    }

    function handlePaymentAjaxFailure(xhr) {
        var response = xhr.responseJSON || {};
        var message = getMessage(response);

        if (!message || message === 'Something went wrong. Please try again.') {
            if (xhr.status === 0) {
                message = 'Network error. Check your connection and try again.';
            } else if (xhr.status >= 500) {
                message = 'Server error while processing payment. Please try again.';
            }
        }

        logCheckoutError('Payment AJAX failed', { status: xhr.status, response: response });
        unlockPaymentModal();
        showPaymentError(message);
        setPayButtonLoading(false);
    }

    function handlePaymentAjaxSuccess(response) {
        if (!response || !response.success) {
            logCheckoutError('Server rejected payment', response);
            unlockPaymentModal();
            showPaymentError(getMessage(response));
            setPayButtonLoading(false);
            return;
        }

        logCheckout('Payment accepted by server', response.data || {});
        showPaymentSuccess(
            getMessage(response),
            getRedirect(response) || doaAcademy.redirects.dashboard
        );
    }

    function openPaymentModal() {
        paymentCompleted = false;
        paymentInProgress = false;
        hidePaymentError();
        $('#dro-payment-modal').modal('show');
    }

    function resetSquareCardState() {
        squareCard = null;
        squareCardInitPromise = null;
        $('#square-card-container').empty();
    }

    function setPayButtonLoading(loading) {
        var $btn = $('#dro-payment-submit');

        if (!$btn.length) {
            return;
        }

        if (loading) {
            $btn.data('doa-original-html', $btn.html());
            $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin mr-2"></i> Processing…');
            return;
        }

        var original = $btn.data('doa-original-html');
        if (original) {
            $btn.html(original);
        }

        $btn.prop('disabled', false);
    }

    function findSquareScript() {
        return document.querySelector('script[data-doa-square-sdk="1"], script[src*="squarecdn.com"]');
    }

    function waitForSquareGlobal(timeoutMs) {
        return new Promise(function (resolve, reject) {
            if (window.Square) {
                resolve();
                return;
            }

            var started = Date.now();

            (function poll() {
                if (window.Square) {
                    resolve();
                    return;
                }

                if (Date.now() - started >= timeoutMs) {
                    reject(new Error('Timed out waiting for window.Square after ' + timeoutMs + 'ms.'));
                    return;
                }

                window.setTimeout(poll, 100);
            })();
        });
    }

    function loadSquareSdk() {
        if (window.Square) {
            logCheckout('Square SDK already available on window.Square');
            return Promise.resolve();
        }

        return new Promise(function (resolve, reject) {
            var config = getSquareConfig();
            var scriptUrl = config.scriptUrl;

            logCheckout('Loading Square SDK…', { scriptUrl: scriptUrl || '(missing)' });

            if (!scriptUrl) {
                reject(new Error('Square payment script is not configured.'));
                return;
            }

            var existing = findSquareScript();

            function handleSuccess(source) {
                waitForSquareGlobal(SQUARE_WAIT_MS).then(function () {
                    logCheckout('Square SDK loaded (' + source + ')');
                    resolve();
                }).catch(function (error) {
                    logCheckoutError('Square script loaded but window.Square is still missing (' + source + ')', {
                        error: error.message,
                        script: existing ? existing.src : scriptUrl
                    });
                    reject(new Error('Square payments did not load. Check browser console for CSP or ad-blocker issues.'));
                });
            }

            function handleFailure(source, errorMessage) {
                logCheckoutError('Square SDK failed to load (' + source + ')', {
                    message: errorMessage,
                    script: existing ? existing.src : scriptUrl
                });
                reject(new Error(errorMessage));
            }

            if (existing) {
                logCheckout('Found existing Square script tag', { src: existing.src });

                waitForSquareGlobal(SQUARE_WAIT_MS).then(function () {
                    logCheckout('Square SDK loaded (existing-script)');
                    resolve();
                }).catch(function (error) {
                    handleFailure('existing-script-timeout', error.message || 'Square payments did not load. Your site security policy (CSP) may be blocking squarecdn.com.');
                });

                return;
            }

            var script = document.createElement('script');
            script.src = scriptUrl;
            script.async = true;
            script.setAttribute('data-doa-square-sdk', '1');
            script.onload = function () {
                handleSuccess('dynamic-script-load');
            };
            script.onerror = function () {
                handleFailure('dynamic-script-error', 'Could not load Square payments. Check your connection or ad blocker.');
            };

            logCheckout('Injecting Square SDK script tag', { src: scriptUrl });
            document.head.appendChild(script);
        });
    }

    function initSquareCard() {
        if (!isSquareCheckout()) {
            return Promise.resolve();
        }

        if (squareCardInitPromise) {
            return squareCardInitPromise;
        }

        var config = getSquareConfig();

        logSquareDiagnostics('initSquareCard');
        validateSquareConfig('initSquareCard');

        if (!config.applicationId || !config.locationId) {
            squareCardInitPromise = Promise.reject(new Error('Square payment settings are incomplete.'));
            return squareCardInitPromise;
        }

        if (!$('#square-card-container').length) {
            squareCardInitPromise = Promise.reject(new Error('Square card container #square-card-container was not found in the modal.'));
            return squareCardInitPromise;
        }

        $('#square-card-container').empty();

        squareCardInitPromise = loadSquareSdk()
            .then(function () {
                logCheckout('Creating Square card element…', {
                    applicationId: maskValue(config.applicationId),
                    locationId: maskValue(config.locationId),
                    environment: config.environment
                });

                return window.Square.payments(config.applicationId, config.locationId).card();
            })
            .then(function (card) {
                squareCard = card;
                logCheckout('Attaching Square card to #square-card-container');
                return card.attach('#square-card-container');
            })
            .then(function () {
                logCheckout('Square card form mounted successfully');
            })
            .catch(function (error) {
                squareCardInitPromise = null;

                logCheckoutError('Square card init failed', {
                    message: error && error.message ? error.message : String(error),
                    stack: error && error.stack ? error.stack : undefined,
                    diagnostics: getSquareDebugSummary()
                });

                throw error;
            });

        return squareCardInitPromise;
    }

    function handleSquareFailure(error, context) {
        var message = (error && error.message) ? error.message : 'Could not load the Square payment form.';
        var issues = validateSquareConfig(context);

        if (message.indexOf('window.Square') !== -1 || message.indexOf('Timed out') !== -1) {
            issues.push('The site Content-Security-Policy may be blocking https://squarecdn.com. Update the plugin and hard refresh.');
            issues.push('Open DevTools → Network, filter "square", and confirm square.js status is 200 (not blocked).');
        }

        logCheckoutError('Payment form error (' + context + ')', {
            message: message,
            issues: issues,
            diagnostics: getSquareDebugSummary()
        });

        showPaymentError(message);
    }

    function processFakePayment() {
        if (!isFakeCheckout()) {
            showPaymentError('Test payments are not enabled.');
            return;
        }

        var nonce = doaAcademy.nonces && doaAcademy.nonces.fake_payment;

        if (!nonce) {
            showPaymentError('Security token missing. Please refresh the page.');
            return;
        }

        lockPaymentModal();
        setPayButtonLoading(true);
        hidePaymentError();

        $.ajax({
            url: doaAcademy.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            timeout: 120000,
            data: {
                action: 'doa_process_fake_payment',
                nonce: nonce
            }
        }).done(function (response) {
            handlePaymentAjaxSuccess(response);
        }).fail(function (xhr) {
            handlePaymentAjaxFailure(xhr);
        });
    }

    function submitSquarePayment(sourceId, verificationToken) {
        var nonce = doaAcademy.nonces && doaAcademy.nonces.square_payment;

        if (!nonce) {
            showPaymentError('Please log in to complete your subscription.');
            return;
        }

        lockPaymentModal();
        setPayButtonLoading(true);
        hidePaymentError();
        logCheckout('Submitting Square payment token to server…');

        var $progressMsg = $('<p class="dro-payment-progress" style="font-size:0.82em;color:#666;margin:10px 0 0;text-align:center;"></p>');
        var progressInitTimer = null;
        var progressUpdateTimer = null;

        progressInitTimer = window.setTimeout(function () {
            $progressMsg.text('Connecting to payment processor… this may take up to 30 seconds.');
            var $btns = $('#dro-payment-submit').closest('.dro-payment-modal-btns');
            if ($btns.length) {
                $btns.after($progressMsg);
            }

            progressUpdateTimer = window.setTimeout(function () {
                $progressMsg.text('Still processing your payment… please wait.');
            }, 20000);
        }, 3000);

        function cleanupProgress() {
            if (progressInitTimer) {
                window.clearTimeout(progressInitTimer);
                progressInitTimer = null;
            }
            if (progressUpdateTimer) {
                window.clearTimeout(progressUpdateTimer);
                progressUpdateTimer = null;
            }
            $progressMsg.remove();
        }

        var ajaxData = {
            action: 'doa_process_square_payment',
            nonce: nonce,
            source_id: sourceId
        };

        if (verificationToken) {
            ajaxData.verification_token = verificationToken;
        }

        $.ajax({
            url: doaAcademy.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            timeout: 120000,
            data: ajaxData
        }).done(function (response) {
            cleanupProgress();
            handlePaymentAjaxSuccess(response);
        }).fail(function (xhr, textStatus) {
            cleanupProgress();
            if (textStatus === 'timeout') {
                logCheckoutError('Payment AJAX timed out after 120s');
                unlockPaymentModal();
                showPaymentError('Payment is taking longer than expected. Please wait a few minutes and check your email — if you were charged you will receive a confirmation, otherwise try again.');
                setPayButtonLoading(false);
            } else {
                handlePaymentAjaxFailure(xhr);
            }
        });
    }

    function preWarmCheckout() {
        if (!isSquareCheckout()) {
            return;
        }

        var nonce = doaAcademy.nonces && doaAcademy.nonces.pre_warm_checkout;
        if (!nonce) {
            logCheckout('Pre-warm skipped: no nonce');
            return;
        }

        logCheckout('Pre-warming Square checkout catalog…');

        $.ajax({
            url: doaAcademy.ajaxUrl,
            method: 'POST',
            dataType: 'json',
            timeout: 40000,
            data: {
                action: 'doa_pre_warm_checkout',
                nonce: nonce
            }
        }).done(function (response) {
            if (response && response.success) {
                logCheckout('Square checkout pre-warm complete');
            } else {
                logCheckoutError('Square checkout pre-warm returned error', response);
            }
        }).fail(function (xhr, textStatus) {
            logCheckoutError('Square checkout pre-warm failed (non-critical)', { status: xhr.status, textStatus: textStatus });
        });
    }

    function processSquarePayment() {
        if (!isSquareCheckout()) {
            showPaymentError('Square payments are not enabled.');
            return;
        }

        if (!squareCard) {
            initSquareCard()
                .then(function () {
                    processSquarePayment();
                })
                .catch(function (error) {
                    handleSquareFailure(error, 'processSquarePayment');
                });
            return;
        }

        setPayButtonLoading(true);
        hidePaymentError();

        squareCard.tokenize().then(function (result) {
            logCheckout('Square tokenize result', result);

            if (result.status !== 'OK' || !result.token) {
                var detail = result.errors && result.errors[0] && result.errors[0].message
                    ? result.errors[0].message
                    : 'Could not verify your card details.';

                logCheckoutError('Square tokenize failed', result.errors || result);
                showPaymentError(detail);
                setPayButtonLoading(false);
                return;
            }

            submitSquarePayment(
                result.token,
                result.verificationToken || result.verification_token || ''
            );
        }).catch(function (error) {
            logCheckoutError('Square tokenize threw an error', error);
            showPaymentError((error && error.message) ? error.message : 'Could not process your card.');
            setPayButtonLoading(false);
        });
    }

    function bindSubscriptionCheckout() {
        if (!$('[data-doa-subscription-page="1"]').length) {
            return;
        }

        if (!isCheckoutEnabled() && !$('#dro-payment-modal').length) {
            return;
        }

        $('#dro-payment-modal')
            .on('hide.bs.modal', function (e) {
                if (paymentInProgress || paymentCompleted) {
                    e.preventDefault();
                }
            })
            .on('shown.bs.modal', function () {
                if (!isSquareCheckout()) {
                    return;
                }

                initSquareCard().catch(function (error) {
                    handleSquareFailure(error, 'modal-open');
                });
            })
            .on('hidden.bs.modal', function () {
                if (paymentInProgress || paymentCompleted) {
                    return;
                }

                resetSquareCardState();
                resetPaymentModalContent();
                unlockPaymentModal();
                setPayButtonLoading(false);
                $('#dro-payment-modal .dro-payment-modal-close').show();
            });

        $(document).on('click', '#dro-subscribe-btn', function (e) {
            e.preventDefault();

            if (doaAcademy.isLoggedIn) {
                if (doaAcademy.accessState === 'active') {
                    window.location.href = doaAcademy.redirects.dashboard;
                    return;
                }

                openPaymentModal();
                return;
            }

            window.location.href = doaAcademy.pageUrls.register || $(this).attr('href');
        });

        $(document).on('click', '#dro-payment-submit', function () {
            if (isSquareCheckout()) {
                processSquarePayment();
                return;
            }

            processFakePayment();
        });
    }

    $(function () {
        var summary = getSquareDebugSummary();
        logCheckout('=== DOA Checkout loaded — open Console to see this ===', summary);

        if (!isCheckoutEnabled()) {
            logCheckoutError(
                'Checkout is NOT enabled. Square is disabled AND fake payments are disabled. ' +
                'Go to WordPress Admin → Plugin Settings → Square to configure.'
            );
        }

        if (isSquareCheckout()) {
            var issues = validateSquareConfig('page-load');
            if (issues.length) {
                logCheckoutError('Square config problems detected on page load:', issues);
            }
        }

        bindSubscriptionCheckout();

        if (isSquareCheckout()) {
            loadSquareSdk().catch(function (error) {
                logCheckoutError('Square SDK preload failed (will retry when modal opens)', error);
            });

            if ($('[data-doa-subscription-page="1"]').length) {
                preWarmCheckout();
            }
        }
    });
}(jQuery));
