"""Check a new player's pack receipt through the ordinary Laravel web routes."""
import os
from pathlib import Path
from uuid import uuid4

from playwright.sync_api import sync_playwright

out = Path(os.environ['PACK_REVIEW_DIR'])
out.mkdir(parents=True, exist_ok=True)
with sync_playwright() as browser_api:
    browser = browser_api.chromium.launch(executable_path=os.environ.get('CHROME_BIN') or None, args=['--no-sandbox'])
    page = browser.new_page(viewport={'width': 1180, 'height': 860}, locale='ar')
    base = 'http://127.0.0.1:8007'
    page.goto(base + '/register')
    account = 'PackReview' + uuid4().hex[:8]
    password = uuid4().hex
    for field,value in [('username',account),('email',account+'@example.test'),('password',password),('password_confirmation',password)]:
        page.locator(f'[name="{field}"]').fill(value)
    page.locator('form[data-testid="registration-form"] button[type="submit"],form[data-testid="registration-form"] button:not([type])').first.click()
    page.wait_for_url('**/games')
    store_page = page.goto(base + '/store')
    assert store_page and store_page.ok and page.url.split('?')[0] == base + '/store', (
        store_page.status if store_page else None, page.url, page.title(),
        page.locator('h1').all_text_contents()[:2])
    if not page.locator('a[href$="/rewards#daily-pack"]').count():
        raise AssertionError(('Missing rewards link from store', page.title(), page.locator('main').inner_text()[:350]))
    page.locator('a[href$="/rewards#daily-pack"]').first.click()
    section = page.locator('#daily-pack')
    button = section.locator('button')
    assert button.is_enabled()
    section.screenshot(path=str(out/'web-pack-ready.png'))
    button.click()
    section.locator('.blue-pack__receipt').wait_for()
    assert section.locator('li').count() == 1 and button.is_disabled()
    section.screenshot(path=str(out/'web-pack-received.png'))
    page.reload()
    assert section.locator('li').count() == 1 and button.is_disabled()
    page.set_viewport_size({'width':390,'height':844})
    assert page.evaluate("document.querySelector('#daily-pack').scrollWidth <= document.querySelector('#daily-pack').clientWidth + 1")
    assert not page.locator('#chatDock').is_visible()
    section.locator('li').first.scroll_into_view_if_needed()
    assert section.locator('li').first.evaluate("el => { const r=el.getBoundingClientRect(); return el.contains(document.elementFromPoint(r.x+r.width/2,r.y+r.height/2)); }")
    section.screenshot(path=str(out/'mobile-web-pack-history.png'))
    page.locator('#chatReopen').click()
    page.locator('#chatDock').wait_for(state='visible', timeout=5000)
    print('PASS: store -> web pack -> receipt -> history after reload -> mobile width')
    browser.close()
