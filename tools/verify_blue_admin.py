"""Run against the throwaway Laravel instance on the Actions runner."""
import os
from pathlib import Path
from playwright.sync_api import sync_playwright, expect

base = 'http://127.0.0.1:8007'
out = Path(os.environ['RUNNER_TEMP']) / 'screens'
out.mkdir(exist_ok=True)

def signed_in(browser, username):
    page = browser.new_page(viewport={'width': 1440, 'height': 1000})
    page.on('pageerror', lambda error: print('Browser error', str(error)[:180]))
    page.goto(base + '/login', wait_until='domcontentloaded')
    form = page.locator('[data-testid="login-form"]')
    form.locator('[name=login]').fill(username)
    form.locator('[name=password]').fill(os.environ['FIXTURE_PASSWORD'])
    form.locator('[type=submit]').click()
    page.wait_for_url('**/games')
    return page

def language(page, lang):
    page.wait_for_load_state('networkidle')
    page.locator('.language-switch-btn').first.click()
    expect(page.locator('#languagePanel')).to_be_visible()
    with page.expect_navigation(wait_until='domcontentloaded'):
        page.locator(f'#languagePanel [data-lang-pick="{lang}"]').click()
    expect(page.locator('html')).to_have_attribute('lang', lang)

def capture(page, name):
    panel = page.locator('.wb-content')
    expect(panel).to_be_visible()
    assert panel.evaluate('e => e.scrollWidth <= e.clientWidth + 2'), name
    panel.screenshot(path=out / (name + '.png'), animations='disabled')

with sync_playwright() as p:
    browser = p.chromium.launch(channel='chrome', headless=True)
    admin = signed_in(browser,'BlueEditor')
    admin.goto(base + '/admin/content/games', wait_until='domcontentloaded')
    details = admin.locator('.wb-content details').filter(has=admin.locator('input[name=name_en][value="Hand"]'))
    details.locator('summary').click()
    details.locator('[name=text_ar]').fill('رتّب أوراقك في مجموعات قبل النزول.')
    details.locator('[name=text_en]').fill('Arrange your cards in groups before melding.')
    details.locator('button').click()
    expect(admin.locator('.wb-content [role=status]')).to_be_visible()
    details.locator('summary').click()
    capture(admin, '01-games-ar')
    language(admin, 'en')
    admin.set_viewport_size({'width':412,'height':915})
    details.locator('summary').click()
    capture(admin, '02-games-en-mobile')
    for section in ['competitions','clubs','tokens']:
        admin.goto(base + '/admin/content/' + section, wait_until='domcontentloaded')
        if section != 'tokens':
            admin.locator('.wb-content details summary').first.click()
        capture(admin, section + '-en-mobile')
    player = signed_in(browser,'BluePlayer')
    player.goto(base + '/game-rules', wait_until='domcontentloaded')
    hand = player.locator('#game-hand')
    expect(hand).to_contain_text('رتّب أوراقك')
    hand.screenshot(path=out / 'player-hand-ar.png')
    language(player,'en')
    expect(hand).to_contain_text('Arrange your cards in groups')
    hand.screenshot(path=out / 'player-hand-en.png')
    assert player.request.get(base + '/admin/content').status == 403
    browser.close()
print('Verified authenticated editor and player flow. Captures:', len(list(out.glob('*.png'))))
