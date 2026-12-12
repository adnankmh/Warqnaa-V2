from hashlib import file_digest
from pathlib import Path
import json
import os
import shutil
import zipfile

def digest(file):
    with file.open('rb') as stream:
        return file_digest(stream,'sha256').hexdigest()

tmp = Path(os.environ['RUNNER_TEMP'])
output = tmp / 'downloads'
output.mkdir()
client = 'Warqnaa-Blue-1.9.0-701'
name = client + '-Admin1'
bundle = tmp / name
source = os.environ['PRODUCT']
original = tmp / (client + '-Complete.zip')
assert digest(original) == 'ccaebd1ae4e1ac99c497172f16969968b97f0728d4e6a750bdc9c5fd177ec3ff'
with zipfile.ZipFile(original) as z:
    z.extractall(tmp)
(tmp / client).rename(bundle)
apk = bundle / 'Android' / (client + '.apk')
assert digest(apk) == '4a0a1f5ea1a2857287fede7b245995997c8dd4e501c15ec31eb9406b36747188'
shutil.copy2(apk,output)
src = bundle / 'Source'
with zipfile.ZipFile(next((tmp/'updated').glob('*-Full.zip'))) as z:
    z.extractall(src)
manifest = json.loads((src/'release-package.json').read_text())
assert manifest['commit'] == source and manifest['sha256'] == digest(src/'source.zip')
with zipfile.ZipFile(src/'source.zip') as z:
    assert z.testzip() is None
    assert any(p.endswith('/AdminContentController.php') for p in z.namelist())
screens = bundle / 'Admin-Screenshots'
shutil.copytree(tmp / 'screens',screens)
assert len(list(screens.glob('*.png'))) == 7
shutil.make_archive(str(output/(name+'-Screenshots')),'zip',bundle,screens.name)
release = bundle / 'release.json'
info = json.loads(release.read_text())
info['client_commit'] = info['commit']
info.update(server_commit=source,admin_verification_run=os.environ['GITHUB_RUN_ID'],admin_screenshots=7)
release.write_text(json.dumps(info,indent=2)+'\n')
readme = bundle / 'اقرأني.txt'
prior = readme.read_text(encoding='utf-8-sig')
readme.write_text('''ورقنا بلو • تحديث الإدارة الأول للبناء 701
للوصول إلى لوحة التحكم بعد نشر خادم Laravel، افتح /admin/content بحساب المدير.
يحتاج كل قسم إلى صلاحية خاصة بالألعاب أو المنافسات أو النوادي أو الاقتصاد.
تُسجّل تعديلات المحتوى في سجل التدقيق. تعرض صفحة التوكنز الحركات ويمكن البحث برقم حساب اللاعب.
تضمّن مجلد Source مصدر الخادم المحدّث ومثبّت ويندوز. تصف الملاحظات التالية بناء التطبيق 701.
تُظهر لقطات Admin-Screenshots تشغيل الموقع بحسابات اختبار وبيانات توضيحية.
\n''' + prior, encoding='utf-8-sig')
archive = shutil.make_archive(str(output/(name+'-Complete')),'zip',tmp,name)
with zipfile.ZipFile(archive) as z:
    assert z.testzip() is None
checksums = ''.join(f'{digest(p)}  {p.name}\n' for p in sorted(output.iterdir()))
(output/'SHA256SUMS.txt').write_text(checksums)
print(checksums)
