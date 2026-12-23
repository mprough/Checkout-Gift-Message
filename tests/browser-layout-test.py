# From the repository root, run with Python and Playwright Chromium installed.
from playwright.sync_api import sync_playwright
import os, subprocess

def render(page):
    return subprocess.check_output([os.getenv('PHP_BIN', 'php'), 'tests/render-fixture.php', page], text=True)
with sync_playwright() as eng:
    b = eng.chromium.launch(executable_path=os.getenv('CHROMIUM_BIN'))
    p = b.new_page()
    p.set_default_timeout(5000)
    errors = []
    p.on('pageerror', lambda e: errors.append(str(e)))
    for size in [375, 1280]:
        p.set_viewport_size(dict(width=size, height=800))
        for name in ['checkout_one', 'checkout_shipping', 'checkout_payment']:
            form = 'checkout_address' if name == 'checkout_shipping' else 'checkout_payment'
            anchor = {'checkout_one': '<div id="checkoutComments"><textarea></textarea></div>', 'checkout_shipping': '<div class="buttonRow forward"><input type="image"></div>', 'checkout_payment': '<div id="paymentSubmit"><button type="submit">Continue</button></div>'}[name]
            p.set_content('<!doctype html><head>' + render(name) + '</head><body><form name="' + form + '"><fieldset><div class="buttonRow forward"><a href="#">Change Address</a></div></fieldset>' + anchor + '</form></body>')
            L = p.locator
            f = L('#checkoutGiftMessageInput')
            f.wait_for()
            assert L('fieldset #checkoutGiftMessageInput').count() == 0
            assert f.input_value() == 'earlier'
            msg = 'New <strong>text</strong> & "日本"'
            f.fill(msg)
            if name == 'checkout_one':
                p.evaluate('() => {document.querySelector(\'#checkoutComments\').remove();document.querySelector(\'form\').insertAdjacentHTML(\'beforeend\',\'<div id="checkoutComments">Replacement</div>\')}')
                assert L('#checkoutComments + #checkoutGiftMessage textarea').input_value() == msg
            elif name == 'checkout_shipping':
                assert L('#checkoutGiftMessage + .buttonRow.forward input').count() == 1
            else:
                assert L('#checkoutGiftMessage + #paymentSubmit').count() == 1
                for text in [msg, '', 'new value']:
                    f.fill(text)
                    p.evaluate('() => {document.querySelector(\'#checkout_confirmation\')?.remove(); document.body.insertAdjacentHTML(\'afterbegin\',\'<form id="checkout_confirmation"><button>Confirm Order</button></form>\')}')
                    assert L('#checkout_confirmation input').input_value() == text
                    assert L('#checkoutGiftMessageReview strong').count() == 0
                    if text:
                        assert L('#checkoutGiftMessageReview p').inner_text() == text
                    else:
                        assert not L('#checkoutGiftMessageReview').count()
            print('PASS layout', name, size, flush=True)
    assert not errors, errors
    b.close()
