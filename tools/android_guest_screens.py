"""Capture guest screens from the installed release APK on the CI emulator."""
from pathlib import Path
import re
import subprocess
import sys
import time
import xml.etree.ElementTree as ET


def adb(*args):
    return subprocess.check_output(['adb', *args], timeout=15)


def locate(pattern, *, button=False, timeout=32):
    deadline = time.monotonic() + timeout
    while time.monotonic() < deadline:
        try:
            adb('shell', 'rm', '-f', '/sdcard/warqnaa-review.xml')
            adb('shell', 'uiautomator', 'dump', '/sdcard/warqnaa-review.xml')
            tree = ET.fromstring(adb('exec-out', 'cat', '/sdcard/warqnaa-review.xml'))
        except (subprocess.SubprocessError, ET.ParseError):
            time.sleep(.5)
            continue
        candidates = []
        for node in tree.iter('node'):
            attrs = node.attrib
            if attrs.get('package') != 'com.warqna.warqna_mobile':
                continue
            if button and (attrs.get('clickable') != 'true' or attrs.get('checkable') == 'true'):
                continue
            label = attrs.get('content-desc', '') + ' ' + attrs.get('text', '')
            if not re.search(pattern, label, re.I):
                continue
            bounds = list(map(int, re.findall(r'\d+', attrs.get('bounds', ''))))
            if len(bounds) == 4 and bounds[2] > bounds[0] and bounds[3] > bounds[1]:
                x1, y1, x2, y2 = bounds
                candidates.append(((x2 - x1) * (y2 - y1), (x1 + x2) // 2, (y1 + y2) // 2))
        if candidates:
            # The game card and the family filter can share a spoken label.
            return max(candidates)[1:]
        time.sleep(.4)
    raise RuntimeError('Guest screen control was unavailable: ' + pattern)


def tap(pattern):
    x, y = locate(pattern, button=True)
    adb('shell', 'input', 'tap', str(x), str(y))


def snapshot(name, dest):
    data = adb('exec-out', 'screencap', '-p')
    if not data.startswith(b'\x89PNG\r\n\x1a\n') or len(data) < 8192:
        raise RuntimeError('No usable frame for ' + name)
    (dest / (name + '.png')).write_bytes(data)


def capture(name, marker, dest):
    locate(marker)
    time.sleep(.6)
    snapshot(name, dest)


def capture_hand_groups(dest):
    marker = 'مجموعاتي|My groups|مجموعة 1|Group 1'
    size = adb('shell', 'wm', 'size').decode()
    width, height = map(int, re.findall(r'(\d+)x(\d+)', size)[-1])
    # Inspect the initial viewport too. Keep gestures away from draggable cards.
    for attempt in range(8):
        try:
            locate(marker, timeout=4)
        except RuntimeError:
            if attempt == 7:
                snapshot('hand-marker-missing', dest)
                (dest/'hand-marker-missing.xml').write_bytes(
                    adb('exec-out','cat','/sdcard/warqnaa-review.xml'))
                raise
            start, end = (.72, .40) if attempt < 4 else (.35, .70)
            x = str(int(width * .12))
            adb('shell','input','swipe',x,str(int(height*start)),x,str(int(height*end)),'490')
            time.sleep(.4)
        else:
            snapshot('hand-group-rack', dest)
            return


if __name__ == '__main__':
    dest = Path(sys.argv[1])
    dest.mkdir(parents=True, exist_ok=True)
    tap('اللعب دون حساب|(?:try|play) without an account|try offline|play as guest')
    capture('guest-home', 'بطولات ورقنا الكبرى|شارك الآن|عالم ورقنا|Warqnaa Blue|Warqnaa Grand|Join now', dest)
    tap(r'^\s*(?:المتجر|Store)(?:[.\s]|$)')
    capture('store', 'حزمة اليوم|Daily pack', dest)
    # Flutter ActionChip may be exposed as a checkable Android control.
    x, y = locate(r'^\s*(?:حزمة اليوم|Daily pack)\s*$')
    adb('shell', 'input', 'tap', str(x), str(y))
    capture('daily-pack', 'افتح الحزمة الآن|Open (?:the )?pack now', dest)
    adb('shell', 'input', 'keyevent', '4')
    locate('حزمة اليوم|Daily pack')
    tap(r'^\s*(?:الألعاب|Games)(?:[.\s]|$)')
    capture('game-library', 'ابحث عن لعبة|جميع الألعاب|Search games|All games', dest)
    # The compact home has game cards without the catalogue's same-name family chips.
    tap(r'^\s*(?:الرئيسية|Home)(?:[.\s]|$)')
    locate('بطولات ورقنا الكبرى|شارك الآن|Warqnaa Grand|Join now')
    tap(r'^\s*(?:طرنيب\s+طرنيب|Tarneeb\s+Tarneeb|طرنيب|Tarneeb)\s*$')
    capture('tarneeb-lobby', 'مباراة ودية|أدوات الغرفة|Friendly match|Room tools', dest)
    tap(r'^\s*(?:العب الآن|Play now)\s*$')
    capture('tarneeb-table', 'مرحلة الطلب|خيارات الطاولة|الكمبيوتر يفكر|Table options|Bidding phase', dest)

    # Start the independent Hand scenario with a fresh guest on this test AVD.
    package = 'com.warqna.warqna_mobile'
    adb('shell', 'pm', 'clear', package)
    if int(adb('shell', 'getprop', 'ro.build.version.sdk').strip()) >= 33:
        adb('shell', 'pm', 'grant', package, 'android.permission.POST_NOTIFICATIONS')
    adb('shell', 'am', 'start', '-W', '-n', package + '/.MainActivity')
    tap('اللعب دون حساب|(?:try|play) without an account|try offline|play as guest')
    locate('بطولات ورقنا الكبرى|شارك الآن|Warqnaa Grand|Join now')
    tap(r'^\s*(?:هاند(?:\s+هاند)?|Hand(?:\s+Hand)?)\s*$')
    tap(r'^\s*(?:العب الآن|Play now)\s*$')
    locate('خيارات الطاولة|Table options')
    capture_hand_groups(dest)
