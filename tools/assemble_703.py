from hashlib import file_digest
from pathlib import Path
from html import escape
import os, json, shutil, zipfile

def digest(path):
    with path.open('rb') as stream:
        return file_digest(stream, 'sha256').hexdigest()

tmp = Path(os.environ['RUNNER_TEMP'])
output = tmp/'downloads'
output.mkdir()
name = 'Warqnaa-Blue-1.9.0-703'
bundle = tmp/name
bundle.mkdir()
apk = output/(name+'.apk')
shutil.copy2(tmp/'apk'/apk.name, apk)
(bundle/'Android').mkdir()
shutil.copy2(apk,bundle/'Android')
with zipfile.ZipFile(apk) as z:
    assert z.testzip() is None
    for arch in ('armeabi-v7a','arm64-v8a','x86_64'):
        assert 'lib/'+arch+'/libapp.so' in z.namelist()
src = bundle/'Source'
with zipfile.ZipFile(tmp/'updated/Warqnaa-v703-Full.zip') as z:
    z.extractall(src)
manifest = json.loads((src/'release-package.json').read_text())
assert manifest['commit'] == os.environ['PRODUCT']
assert manifest['release'] == '1.9.0+703' and manifest['sha256'] == digest(src/'source.zip')
with zipfile.ZipFile(src/'source.zip') as z:
    assert z.testzip() is None
    for required in ('r702_catalog.dart','r703_offers.dart','BlueOffersTest.php','AdminContentController.php'):
        assert any(p.endswith('/'+required) for p in z.namelist())
shutil.copytree(tmp/'web',bundle/'Web')
assert (bundle/'Web'/'main.dart.js').stat().st_size>1000000
assert (bundle/'Web'/'index.html').exists()
shots=bundle/'Screenshots'
shutil.copytree(tmp/'screens',shots/'Website')
shutil.copytree(tmp/'device',shots/'Android')
titles={'03-prices-en-mobile':'معاينة الأسعار على الهاتف','04-campaign-ar':'إدارة العروض','05-deals-en':'توفير التوكنز في المتجر','guest-home':'الرئيسية','store':'المتجر','daily-pack':'الحزمة اليومية','game-library':'مكتبة الألعاب','tarneeb-lobby':'صالة الطرنيب','tarneeb-table':'طاولة الطرنيب','hand-group-rack':'ترتيب الهاند','01-games-ar':'إدارة الألعاب','02-games-en-mobile':'إدارة الألعاب بالإنجليزية','competitions-en-mobile':'تعديل المنافسات','clubs-en-mobile':'إعدادات النادي','tokens-en-mobile':'حركة التوكنز','player-hand-ar':'قواعد الهاند','player-hand-en':'قواعد الهاند بالإنجليزية'}
html = """<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ورقنا بلو 703</title><style>body{color:#fff;background:#071b39;font-family:Arial;margin:5vw}h2{color:#f2cc82}section{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,255px),1fr));gap:20px}img{width:100%;height:340px;object-fit:contain}a{text-decoration:none;color:#fff;background:#123158;border-radius:16px;padding:14px;text-align:center;display:grid;gap:12px}</style><h1>ورقنا بلو • 703</h1>"""
for folder,title in [('Android','تطبيق Android على المحاكي'),('Website','الموقع ولوحة الإدارة بحسابات اختبار')]:
    images=sorted((shots/folder).glob('*.png'))
    assert len(images)>=7, images
    html += f'<h2>{title}</h2><section>'
    for path in images:
        assert path.read_bytes()[:8] == b'\x89PNG\r\n\x1a\n'
        rel = escape(str(path.relative_to(shots)))
        label = escape(titles.get(path.stem,path.stem))
        html += f'<a href="{rel}"><img src="{rel}" alt="{label}">{label}</a>'
    html += '</section>'
(shots/'index.html').write_text(html+'</html>')
(bundle/'release.json').write_text(json.dumps(dict(version='1.9.0+703',commit=manifest['commit'],apk_sha256=digest(apk),client=os.environ["CLIENT"],server_tests=os.environ["SERVER_RUN"],tests=os.environ['CHECK_RUN'],verification=os.environ['GITHUB_RUN_ID'],screenshots=len(list(shots.rglob('*.png')))),indent=2))
(bundle/'اقرأني.txt').write_text("""ورقنا بلو • 1.9.0 البناء 703
Android  |  ملف التطبيق التجريبي الموقّع. افحص توافق التوقيع عند الترقية من بناء تجريبي قديم.
Web  |  نسخة Flutter Web المبنية للاستضافة.
Source  |  المصدر الكامل للخادم والتطبيق ومثبّت ويندوز. راجع README_AR.txt قبل التثبيت.
Screenshots  |  افتح index.html لمشاهدة صور من تشغيل المحاكي والموقع.

لإدارة العروض، ادخل بحساب يحمل صلاحية التجارة إلى /admin/commerce/offers
اختر المنتجات وحدّد البداية بتوقيت الخادم. إذا تركت النهاية فارغة سيحسبها النظام حسب الفئة، باستثناء العرض المخصص.
راجع التوفير في المعاينة، ثم اختر النشر قبل الحفظ. من دون النشر يبقى العرض متوقفًا. تخص العروض مشتريات التوكنز داخل المتجر فقط.
يُطبّق أعلى خصم متاح دون جمع الخصومات. حدّث المتجر لرؤية أي عروض جديدة.

بعد نشر Laravel وربطه بالتطبيق، افتح /admin/content بحساب مدير له صلاحية إدارة الألعاب.
احفظ الاسم وملاحظات القواعد باللغتين. بحساب اللاعب المتصل، افتح مكتبة الألعاب واضغط زر التحديث.
تستخدم جلسات الضيف واللعب المحلي الأسماء والقواعد المدمجة. المدفوعات الحقيقية تحتاج إعدادًا مستقلاً.
""",encoding='utf-8-sig')
shutil.make_archive(str(output/(name+'-Screenshots')),'zip',bundle,'Screenshots')
shutil.make_archive(str(output/(name+'-Complete')),'zip',tmp,name)
for file in output.glob('*.zip'):
    with zipfile.ZipFile(file) as z:
        assert z.testzip() is None
checksums=''.join(f'{digest(p)}  {p.name}\n' for p in sorted(output.iterdir()))
(output/'SHA256SUMS.txt').write_text(checksums)
print(checksums)
