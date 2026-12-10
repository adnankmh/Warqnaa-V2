"""Assemble the pinned 700 / Rewards R1 client, source and runtime captures."""
from hashlib import sha256
from html import escape
from pathlib import Path
from shutil import copy2, copytree, make_archive
from zipfile import ZipFile
import json
import os

root = Path(os.environ["BLUE_STAGE"])
incoming = root / "inputs"
downloads = root / "downloads"
downloads.mkdir()
name = "Warqnaa-Blue-1.9.0-700-Rewards-R1-CI1"
bundle = root / name
android = bundle / "Android"
android.mkdir(parents=True)
apk = downloads / "Warqnaa-Blue-1.9.0-700.apk"
copy2(incoming / "apk/warqna-v700-safe.apk", apk)
expected = "a80c910cf968850bac2cece7e52ec1eef1101a3ce39b104dc39c4936cd7c412e"
client = "18645caf290ed9c38ea0aa7480f33bfd4b52df64"
server = "45b43d2e1b8b32fdbf7bf412ba44dc00f3e36b44"

def digest(path):
    with path.open("rb") as stream:
        from hashlib import file_digest
        return file_digest(stream, "sha256").hexdigest()

assert digest(apk) == expected
assert (incoming / "apk/source-commit.txt").read_text().strip() == client
with ZipFile(apk) as pkg:
    assert pkg.testzip() is None
    for abi in ("arm64-v8a", "armeabi-v7a", "x86_64"):
        assert f"lib/{abi}/libapp.so" in pkg.namelist()
copy2(apk, android)
startup = json.loads((incoming / "android/result.json").read_text())
assert startup["status"] == "PASSED" and startup["apk_sha256"] == expected
web = incoming / "web/web"
assert (web / "index.html").is_file() and (web / "main.dart.js").stat().st_size > 100000
copytree(web, bundle / "Web")

src = bundle / "Source"
with ZipFile(next((root / "source").glob("*-Full.zip"))) as pkg:
    pkg.extractall(src)
manifest = json.loads((src / "release-package.json").read_text())
assert manifest["commit"] == server and manifest["sha256"] == digest(src / "source.zip")

gallery = bundle / "Screenshots"
gallery.mkdir()
figures = []
def capture(path, section, title):
    target = gallery / section / path.name
    target.parent.mkdir(exist_ok=True)
    assert path.read_bytes()[:8] == b"\x89PNG\r\n\x1a\n"
    copy2(path, target)
    url = escape(target.relative_to(gallery).as_posix())
    figures.append(f'<a href="{url}"><img loading="lazy" alt="{escape(title)}" src="{url}"><span>{escape(title)}</span></a>')

for file, title in [("home","الرئيسية"),("hand-table","طاولة الهاند ومجموعات الأوراق")]:
    capture(incoming / f"android/guest/{file}.png","Android",title+" — تطبيق أندرويد")
for file, title in [("store","متجر التطبيق"),("daily-pack","الحزمة اليومية داخل التطبيق")]:
    capture(incoming / f"shop/{file}.png","Android",title)
for file,title in [("web-pack-ready","الحزمة قبل الاستلام"),("web-pack-received","إيصال الجائزة"),("mobile-web-pack-history","سجل الجوائز على شاشة الهاتف")]:
    capture(incoming / f"rewards/{file}.png","Rewards",title)
for game,title in [("hand","الهاند"),("banakil","البناكل"),("trix","تركس"),("baloot","البلوت"),("tarneeb","الطرنيب"),("basra","البصرة")]:
    for size,device in [("1280x800","كمبيوتر"),("390x844","هاتف")]:
        capture(incoming / f"runtime/local-tables/ar-{game}-{size}.png","Tables",f"{title} — الويب على {device}")
for screen,title in [("store","المتجر"),("store-collections","مقتنيات المتجر"),("r21-clubs","النوادي")]:
    for size,device in [("1280x800","كمبيوتر"),("390x844","هاتف")]:
        capture(incoming / f"runtime/screenshots/ar-{screen}-{size}.png","Community",f"{title} — الويب على {device}")
for size in ["390x844","1440x900"]:
    capture(incoming / f"runtime/screenshots/ar-r51-home-tournaments-{size}.png","Community",f"البطولات — {size}")

(gallery/"index.html").write_text("""<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>لقطات ورقنا بلو</title><style>*{box-sizing:border-box}body{margin:auto;max-width:1200px;padding:24px;font:16px/1.7 Arial,sans-serif;background:#091d34;color:white}main{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:14px}a{color:white;background:#183752;border-radius:12px;padding:10px;text-align:center;text-decoration:none}img{display:block;width:100%;height:260px;object-fit:contain}</style><h1>ورقنا بلو</h1><p>اختر أي لقطة لفتحها بدقتها الأصلية.</p><main>"""+"".join(figures)+"</main></html>")
(bundle/"اقرأني.txt").write_text("""ورقنا بلو 1.9.0 — البناء 700 وتحديث المكافآت R1
Android — ثبّت ملف APK على هاتف أندرويد، ثم اختر اللعب دون حساب لتجربة الطاولات. التطبيق موقّع بشهادة اختبار. النشر العام يتطلب توقيع المالك.
Web — لمعاينة موقع Flutter محليًا شغّل python -m http.server 8080 داخل مجلد Web وافتح http://localhost:8080
Source — المصدر الكامل للتطبيق والموقع وخادم Laravel وأدوات تثبيت ويندوز. اتبع التعليمات في Source/README_AR.txt.
Screenshots — افتح index.html لمشاهدة الصور من تشغيل التطبيق والويب.
المكافآت — افتح المتجر ثم الحزمة اليومية وسجل جوائزي في موقع Laravel. الحزمة مجانية لكل يوم خادم بفاصل 12 ساعة على الأقل. يُعرض آخر ثماني جوائز مع وقت الاستلام وتاريخ الانتهاء عند وجوده.
لتشغيل الحسابات والمكافآت المتصلة يلزم نشر الخادم المرفق وضبط عنوان API في فحص الاتصال على الهاتف. بوابة الدفع في الوضع التجريبي.
""")
report = {"client_commit":client,"server_commit":server,"apk_sha256":expected,"android_startup":startup,"android_evidence_run":47513654809,"android_extended_test":"Android 15 startup and Hand verified; Android 11 guest store and daily pack verified.","android_guest_store_run":48301539777,"browser_and_server_run":48648677084,"server_tests":347,"assertions":4721,"screenshots":len(figures),"distribution":"direct-install test APK; no production payment or hosting configured"}
(bundle/"release.json").write_text(json.dumps(report,indent=2))
make_archive(str(downloads / (name+"-Complete")),"zip",root_dir=root,base_dir=name)
make_archive(str(downloads / (name+"-Screenshots")),"zip",root_dir=bundle,base_dir="Screenshots")
for file in downloads.glob("*.zip"):
    with ZipFile(file) as archive:
        assert archive.testzip() is None
(downloads/"SHA256SUMS.txt").write_text("".join(f"{digest(file)}  {file.name}\n" for file in sorted(downloads.iterdir())))
print(f"Verified package, binaries, source and {len(figures)} runtime captures.")
