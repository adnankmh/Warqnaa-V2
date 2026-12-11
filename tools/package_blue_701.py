"""Refresh the complete CI1 distribution with the tested 701 clients and exact source."""
from hashlib import file_digest
from pathlib import Path
from shutil import copytree, copy2, make_archive, rmtree
from zipfile import ZipFile
import json, os

stage = Path(os.environ['RUNNER_TEMP']) / 'delivery'
new = 'Warqnaa-Blue-1.9.0-701'
old = 'Warqnaa-Blue-1.9.0-700-Rewards-R1-CI1'
with ZipFile(stage / (old + '-Complete.zip')) as archive:
    archive.extractall(stage)
bundle = stage / new
(stage / old).rename(bundle)
output = stage / 'downloads'
output.mkdir()
for name in ['Source','Web','Android']:
    rmtree(bundle/name)
with ZipFile(stage/'source/Warqnaa-v701-Full.zip') as archive:
    archive.extractall(bundle/'Source')
manifest = json.loads((bundle/'Source/release-package.json').read_text())
assert manifest['commit'] == os.environ['GITHUB_SHA'] and manifest['release'] == '1.9.0+701'
copytree('flutter_app/build/web', bundle/'Web')
assert (bundle/'Web/main.dart.js').stat().st_size > 1_000_000
apk = output/(new+'.apk')
copy2('flutter_app/build/app/outputs/flutter-apk/warqna-v701-safe.apk', apk)
(bundle/'Android').mkdir()
copy2(apk,bundle/'Android')
with apk.open('rb') as stream:
    checksum = file_digest(stream,'sha256').hexdigest()
gallery = bundle/'Screenshots'
current = gallery/'Build701'
copytree('guest',current)
for image in ['guest-home.png','store.png','daily-pack.png','hand-group-rack.png']:
    assert (current/image).read_bytes()[:8] == b'\x89PNG\r\n\x1a\n'
index = gallery/'index.html'
cards = []
for file,title in [('guest-home','الرئيسية'),('store','المتجر'),('daily-pack','الحزمة اليومية'),('hand-group-rack','ترتيب الهاند')]:
    cards.append(f'<a href="Build701/{file}.png"><img src="Build701/{file}.png" alt="{title}"><span>{title}</span></a>')
index.write_text(index.read_text().replace('<main>','<h2>تطبيق أندرويد 701</h2><main>'+''.join(cards)+'</main><h2>لقطات مرجعية من البناء 700</h2><main>',1))
(bundle/'release.json').write_text(json.dumps({'version':'1.9.0+701','commit':os.environ['GITHUB_SHA'],'apk_sha256':checksum,'verification_run':os.environ['GITHUB_RUN_ID'],'screenshots':len(list(gallery.rglob('*.png')))},indent=2))
(bundle/'اقرأني.txt').write_text('ورقنا بلو — البناء 701\nAndroid يحتوي تطبيق التثبيت المباشر. Web يحتوي واجهة الويب المبنية. Source يحتوي المصدر الكامل ومُثبّت ويندوز. افتح Screenshots/index.html لمشاهدة لقطات التشغيل.\nتدعم نافذة الحزمة العربية والإنجليزية وتوضح متى يلزم تسجيل الدخول. يعرض إيصال الجائزة وقت الاستلام وانتهاء الصلاحية عند توفره.\nتحتاج خدمات الحسابات إلى خادم منشور. بوابة الدفع تجريبية.\n')
make_archive(str(output/(new+'-Complete')), 'zip', root_dir=stage,base_dir=new)
make_archive(str(output/(new+'-Screenshots')), 'zip', root_dir=bundle,base_dir='Screenshots')
lines=[]
for path in sorted(output.iterdir()):
    with ZipFile(path) as archive:
        assert archive.testzip() is None
    with path.open('rb') as stream:
        lines.append(file_digest(stream,'sha256').hexdigest()+'  '+path.name+'\n')
(output/'SHA256SUMS.txt').write_text(''.join(lines))
