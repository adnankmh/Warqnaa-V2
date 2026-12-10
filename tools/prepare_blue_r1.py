"""Package the pinned clients and current CI source from the previous verified release."""
import hashlib
import json
import os
from pathlib import Path
import shutil
from zipfile import ZipFile

stage = Path(os.environ["BLUE_STAGE"])
previous = "Warqnaa-Blue-1.9.0-700-Rewards-R1"
name = previous + "-CI1"
out = stage / "downloads"
out.mkdir()
bundle = stage / name
inputs = stage / "inputs"
source = "45b43d2e1b8b32fdbf7bf412ba44dc00f3e36b44"
expected_apk = "a80c910cf968850bac2cece7e52ec1eef1101a3ce39b104dc39c4936cd7c412e"

def digest(path):
    with path.open("rb") as stream:
        return hashlib.file_digest(stream, "sha256").hexdigest()

with ZipFile(inputs / (previous + "-Complete.zip")) as archive:
    assert archive.testzip() is None
    archive.extractall(stage)
(stage / previous).rename(bundle)
with ZipFile(next((stage / "source").glob("*-Full.zip"))) as archive:
    archive.extractall(bundle / "Source")
manifest = json.loads((bundle / "Source/release-package.json").read_text())
assert manifest["commit"] == source
assert manifest["sha256"] == digest(bundle / "Source/source.zip")
apk = bundle / "Android/Warqnaa-Blue-1.9.0-700.apk"
assert digest(apk) == expected_apk
shutil.copy2(apk, out)
assert (bundle / "Web/index.html").is_file()
assert (bundle / "Web/main.dart.js").stat().st_size > 100000

gallery = bundle / "Screenshots"
cards = []
for filename, title in [("store.png", "متجر تطبيق أندرويد"), ("daily-pack.png", "الحزمة اليومية في تطبيق أندرويد")]:
    image = inputs / "shop" / filename
    assert image.read_bytes()[:8] == bytes.fromhex("89504e470d0a1a0a")
    shutil.copy2(image, gallery / "Android")
    cards.append(f'<a href="Android/{filename}"><img src="Android/{filename}" alt="{title}" loading="lazy"><span>{title}</span></a>')
index = gallery / "index.html"
html = index.read_text()
assert html.count("</main>") == 1
index.write_text(html.replace("</main>", "".join(cards) + "</main>"))
images = list(gallery.rglob("*.png"))
assert len(images) == 27
metadata = bundle / "release.json"
report = json.loads(metadata.read_text())
report.update(server_commit=source, android_guest_store_run=48301539777,
              browser_and_server_run=48648677084, screenshots=len(images),
              android_extended_test="Android 15 startup and Hand verified. Android 11 guest store and daily pack verified.")
metadata.write_text(json.dumps(report, indent=2))
notes = bundle / "اقرأني.txt"
with notes.open("a") as stream:
    stream.write("\nتحديث CI1 — فحص بدء التشغيل على Android 15 واختبار واجهات الضيف على Android 11. يحتوي مجلد Source على ملفات GitHub Actions المحدّثة.\n")
shutil.make_archive(str(out/(name+"-Complete")), "zip", root_dir=stage, base_dir=name)
shutil.make_archive(str(out/(name+"-Screenshots")), "zip", root_dir=bundle, base_dir="Screenshots")
for path in out.glob("*.zip"):
    with ZipFile(path) as archive:
        assert archive.testzip() is None
sums = "".join(f"{digest(path)}  {path.name}\n" for path in sorted(out.iterdir()))
(out/"SHA256SUMS.txt").write_text(sums)
print(f"Verified server source, exact APK, website and {len(images)} screens.")
