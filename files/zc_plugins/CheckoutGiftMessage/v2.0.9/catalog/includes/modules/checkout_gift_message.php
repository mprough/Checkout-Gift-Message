<?php
if (!defined('IS_ADMIN_FLAG')) {
    die('Illegal Access');
}

if (!defined('CHECKOUT_GIFT_MESSAGE_STATUS') || CHECKOUT_GIFT_MESSAGE_STATUS !== 'true') {
    return;
}

$giftMessagePages = ['checkout_shipping', 'checkout_payment', 'checkout_confirmation', 'checkout_one', 'checkout_one_confirmation'];
if (!in_array($current_page_base, $giftMessagePages, true)) {
    return;
}

$giftMessageName = trim((string)CHECKOUT_GIFT_MESSAGE_NAME) !== '' ? CHECKOUT_GIFT_MESSAGE_NAME : 'Gift message';
$giftMessageDirections = (string)CHECKOUT_GIFT_MESSAGE_DIRECTIONS;
$giftMessagePlaceholder = (string)CHECKOUT_GIFT_MESSAGE_PLACEHOLDER;

$giftMessageValue = (string)($_SESSION['checkout_gift_message'] ?? '');
?>
<script>
(() => {
    'use strict';
    const page = <?= json_encode($current_page_base) ?>;
    const config = <?= json_encode([
        'name' => $giftMessageName,
        'directions' => $giftMessageDirections,
        'placeholder' => $giftMessagePlaceholder,
        'maxLength' => $giftMessageMaxLength,
        'value' => $giftMessageValue,
    ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;


    function element(tag, attributes, text) {
        const node = document.createElement(tag);
        Object.entries(attributes || {}).forEach(([key, value]) => node.setAttribute(key, value));
        if (text !== undefined && text !== '') node.textContent = text;
        return node;
    }

    function buildEditor() {
        const wrapper = element('section', {
            id: 'checkoutGiftMessage',
            class: 'checkout-gift-message',
            'aria-labelledby': 'checkoutGiftMessageHeading',
        });
        wrapper.appendChild(element('h3', {id: 'checkoutGiftMessageHeading'}, config.name));
        if (config.directions) wrapper.appendChild(element('p', {class: 'checkout-gift-message-directions'}, config.directions));
        const label = element('label', {for: 'checkoutGiftMessageInput', class: 'checkout-gift-message-label'}, config.name);
        const textarea = element('textarea', {
            id: 'checkoutGiftMessageInput',
            name: 'checkout_gift_message',
            rows: '4',
            maxlength: String(config.maxLength),
            placeholder: config.placeholder,
        });
        textarea.value = config.value;
        textarea.addEventListener('input', () => { config.value = textarea.value; });
        wrapper.append(label, textarea);
        return wrapper;
    }

    function buildReview() {
        if (!config.value) return null;
        const wrapper = element('div', {id: 'checkoutGiftMessageReview', class: 'checkout-gift-message-review'});
        wrapper.appendChild(element('h3', {}, config.name));
        wrapper.appendChild(element('p', {}, config.value));
        return wrapper;
    }

    function postsToStore(form) {
        // Resolve relative actions against the document base, including <base href>.
        // A submit button can override the action. Omit the optional field if any
        // destination is external, even when a gateway submits via form.submit().
        function local(action) {
            try {
                const url = new URL(action || location.href, document.baseURI);
                return /^https?:$/.test(url.protocol) && url.origin === location.origin;
            } catch {
                return false;
            }
        }
        return local(form.getAttribute('action')) && Array.from(document.querySelectorAll('[formaction]')).every(control =>
            control.form !== form || local(control.getAttribute('formaction')));
    }

    function syncConfirmationForm(form) {
        let input = form.querySelector('input[type="hidden"][name="checkout_gift_message"]');
        if (postsToStore(form)) {
            if (!input) {
                input = element('input', {type: 'hidden', name: 'checkout_gift_message'});
                form.appendChild(input);
            }
            input.value = config.value;
        } else if (input) {
            input.remove();
        }
        if (!form.querySelector('#checkoutGiftMessageReview')) {
            const review = buildReview();
            if (review) form.prepend(review);
        }
    }

    function inject() {
        // Wait for the complete form before choosing an anchor. OPC may replace
        // its comments block later, so keep the same editor and its current text.
        if (document.readyState === 'loading') return;
        document.querySelectorAll('form#checkout_confirmation, form[name="checkout_confirmation"]').forEach(syncConfirmationForm);
        if (page === 'checkout_one') {
            const editor = document.getElementById('checkoutGiftMessage');
            const anchor = document.querySelector('form #checkoutComments');
            if (anchor && editor && anchor.nextElementSibling !== editor && !editor.contains(anchor)) {
                anchor.after(editor);
            }
        }
        if (document.getElementById('checkoutGiftMessage') || document.getElementById('checkoutGiftMessageReview')) return;
        let form;
        if (page === 'checkout_shipping') form = document.querySelector('form[name="checkout_address"]');
        if (page === 'checkout_payment') form = document.querySelector('form[name="checkout_payment"]');
        if (page === 'checkout_one') form = document.querySelector('form#checkout_payment, form[name="checkout_payment"], form[action*="checkout_one_confirmation"]');
        if (!form) return;
        if (page === 'checkout_one') {
            const comments = form.querySelector('#checkoutComments');
            if (comments) {
                comments.after(buildEditor());
                return;
            }
        }
        // Use the checkout controls, never an address-book link or coupon button.
        let target = form.querySelector('#paymentSubmit, #checkoutShippingDefault-btn-toolbar1, #conditions-div');
        if (!target) {
            const controls = Array.from(form.querySelectorAll('button, input')).filter(control =>
                control.type === 'submit' || control.type === 'image');
            const candidates = controls.filter(control => {
                const hints = [control.id, control.name, control.value, control.alt, control.src,
                    control.textContent, control.getAttribute('formaction')].join(' ');
                return !/coupon|redeem|dc_redeem_code/i.test(hints) &&
                    !control.closest('#checkoutPaymentDiscount, #discountcoupon, .coupon, [id*="coupon" i]');
            });
            const submit = candidates.find(control =>
                /submitFunction|continue|confirm.order/i.test([control.getAttribute('onclick'),
                    control.id, control.name, control.alt, control.src, control.textContent].join(' ')))
                || candidates.pop();
            target = submit && (submit.closest('.buttonRow') || submit);
        }
        if (target) target.before(buildEditor());
        else form.appendChild(buildEditor());
    }

    // Keep the form stable during clicks, validation and OPC address edits.
    window.addEventListener('pagehide', () => document.documentElement.classList.add('checkout-gift-message-transition'));
    window.addEventListener('pageshow', () => {
        document.documentElement.classList.remove('checkout-gift-message-transition');
        inject();
    });
    document.addEventListener('DOMContentLoaded', inject);
    // Recheck at serialization time if script rewrites an action and submits
    // synchronously, before MutationObserver can run.
    document.addEventListener('formdata', event => {
        if (event.target.matches('form#checkout_confirmation, form[name="checkout_confirmation"]') &&
            !postsToStore(event.target)) {
            event.formData.delete('checkout_gift_message');
        }
    }, true);
    if (page !== 'checkout_shipping') {
        // Confirmation can arrive in the current document after DOMContentLoaded.
        new MutationObserver(inject).observe(document.documentElement, {childList: true, subtree: true, attributes: true, attributeFilter: ['action', 'formaction', 'form', 'href']});
    }
})();
</script>
<style>
#checkoutGiftMessage {
    box-sizing: border-box;
    clear: both;
    width: 100%;
    margin: 1rem 0;
    padding: 1rem;
    border: 1px solid #d2d2d2;
    border-radius: .35rem;
    background: #f7f7f7;
}
#checkoutGiftMessage[hidden] { display: none !important; }
.checkout-gift-message-transition #checkoutGiftMessage,
.checkout-gift-message-transition #checkoutGiftMessageReview { visibility: hidden !important; }
#checkoutGiftMessage h3 {
    margin: 0 0 .35rem;
    padding: 0;
    font-size: 1.15rem;
    line-height: 1.3;
}
#checkoutGiftMessage .checkout-gift-message-directions { margin: 0 0 .75rem; }
#checkoutGiftMessage .checkout-gift-message-label {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}
#checkoutGiftMessage textarea {
    display: block;
    box-sizing: border-box;
    width: 100%;
    min-height: 7rem;
    margin: 0;
    padding: .65rem .75rem;
    resize: vertical;
}
#checkoutGiftMessageReview {
    box-sizing: border-box;
    width: 100%;
    margin: 0 0 1rem;
    padding: 1rem;
    border: 1px solid #d2d2d2;
    border-radius: .35rem;
    background: #f7f7f7;
}
#checkoutGiftMessageReview h3 { margin: 0 0 .35rem; font-size: 1.15rem; }
#checkoutGiftMessageReview p { margin: 0; white-space: pre-wrap; }
</style>
