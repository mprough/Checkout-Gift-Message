# From the repository root, run with Python and Playwright Chromium installed.
from playwright.sync_api import sync_playwright
import os, subprocess

def render(page):
    return subprocess.check_output([os.getenv('PHP_BIN', 'php'), 'tests/render-fixture.php', page], text=True)
with sync_playwright() as eng:
    b = eng.chromium.launch(executable_path=os.getenv('CHROMIUM_BIN'))
    p = b.new_page()
    p.set_default_timeout(5000)
    p.route('**/*', lambda route: route.fulfill(status=204) if 'gateway.invalid' in route.request.url else route.fulfill(status=200, body='<html></html>', content_type='text/html'))
    p.goto('https://shop.invalid/')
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
        # Custom payment templates can place a second submit control after Continue.
        for coupon in ['<button>Redeem Coupon</button>', '<input type="image" src="btn_coupon.png">']:
            p.set_content('<head>' + render('checkout_payment') + '</head><body><form name="checkout_payment"><div class="buttonRow" id="next"><button>Continue</button></div><div class="buttonRow">' + coupon + '</div></form></body>')
            assert p.locator('#checkoutGiftMessage + #next').count() == 1
        for page in ['checkout_confirmation', 'checkout_payment', 'checkout_one', 'checkout_one_confirmation']:
            p.set_content('<head>' + render(page) + '</head><body><form id="checkout_confirmation" method="post" action="/checkout"><button>Confirm</button></form></body>')
            form = p.locator('#checkout_confirmation')
            field = form.locator('input[name=checkout_gift_message]')
            assert field.input_value() == 'earlier'
            for action in ['https://gateway.invalid/pay', '//gateway.invalid', 'http://shop.invalid/', 'https://shop.invalid:8443/', 'https://[', 'data:text/plain,x']:
                form.evaluate('(f, a) => f.setAttribute("action",a)', action)
                assert field.count() == 0, action
                assert form.locator('#checkoutGiftMessageReview p').inner_text() == 'earlier'
                assert not form.evaluate('f => new FormData(f).has("checkout_gift_message")')
            form.evaluate('f => f.action = "https://shop.invalid/index.php"')
            assert field.input_value() == 'earlier'
            form.locator('button').evaluate('b => b.formAction = "https://gateway.invalid"')
            assert field.count() == 0
            form.locator('button').evaluate('b => b.removeAttribute("formaction")')
            assert field.input_value() == 'earlier'
            assert not form.evaluate('f => {f.action="https://gateway.invalid"; return new FormData(f).has("checkout_gift_message")}')
            with p.expect_request('https://gateway.invalid/pay') as sent:
                form.evaluate('f => {f.action="/checkout"; f.action="https://gateway.invalid/pay"; f.submit()}')
            assert 'checkout_gift_message' not in (sent.value.post_data or '')
            print('PASS destination', page, size)
    assert not errors, errors
    b.close()
