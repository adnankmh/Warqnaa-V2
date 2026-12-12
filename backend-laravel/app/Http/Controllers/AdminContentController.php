<?php

namespace App\Http\Controllers;

use App\Models\{Club, Game, Tournament, WalletTransaction};
use App\Services\Games\GameCatalog;
use App\Services\Games\EnsureGameCatalog;
use App\Services\Platform\AdminAuditService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AdminContentController
{
    private const PERMISSIONS = ['games'=>'game_rules', 'competitions'=>'competitive', 'clubs'=>'clubs', 'tokens'=>'economy'];
    private const MODELS = ['games'=>Game::class, 'competitions'=>Tournament::class, 'clubs'=>Club::class, 'tokens'=>WalletTransaction::class];

    public function index(Request $request, ?string $section = null)
    {
        $tabs = array_keys(array_filter(self::PERMISSIONS, fn ($permission) => $request->user()->hasAdminPermission($permission)));
        $section ??= $tabs[0] ?? null;
        abort_unless(in_array($section, $tabs, true), 403);
        $request->validate(['account' => 'nullable|integer|min:1']);
        $query = self::MODELS[$section]::query();
        if ($section === 'games') {
            EnsureGameCatalog::initialize();
            $query->whereIn('key', GameCatalog::customerKeys())->orderBy('key');
        } else {
            $query->orderByDesc('id');
        }
        if ($section === 'tokens' && $request->filled('account')) {
            $account = $request->integer('account');
            $query->where(fn ($q) => $q->where('user_id', $account)->orWhere('counterparty_id', $account));
        }
        $rows = $query->paginate(20)->withQueryString();
        return view('admin.content', compact('rows','tabs','section'));
    }

    public static function revision(Model $row): string
    {
        $fields = match (true) {
            $row instanceof Game => ['name','rules'],
            $row instanceof Tournament => ['name','description'],
            $row instanceof Club => ['name','description','visibility'],
        };
        return hash('sha256', json_encode($row->only($fields), JSON_THROW_ON_ERROR));
    }

    public function update(Request $request, string $section, int $id, AdminAuditService $audit)
    {
        abort_unless(in_array($section, ['games','competitions','clubs'], true), 404);
        abort_unless($request->user()->hasAdminPermission(self::PERMISSIONS[$section]), 403);
        $fields = $section === 'clubs' ? [
            'name' => ['required','string','max:120',Rule::unique('clubs','name')->ignore($id)],
            'description' => 'present|nullable|string|max:1000',
            'visibility' => 'required|in:public,request,private',
        ] : [
            'name_ar'=>'required|string|max:120', 'name_en'=>'required|string|max:120',
            'text_ar'=>'present|nullable|string|max:10000', 'text_en'=>'present|nullable|string|max:10000',
        ];
        $data = $request->validate(['revision'=>'required|string|size:64'] + $fields);
        DB::transaction(function () use ($request,$section,$id,$data,$audit) {
            $query = self::MODELS[$section]::query();
            if ($section === 'games') {
                $query->whereIn('key', GameCatalog::customerKeys());
            }
            $row = $query->lockForUpdate()->findOrFail($id);
            abort_unless(hash_equals(self::revision($row), $data['revision']), 409,
                app()->isLocale('ar') ? 'تغيّر المحتوى. حدّث الصفحة وراجع التعديل.' : 'This content changed. Reload and review your edit.');
            if ($section === 'clubs') {
                $changes = array_intersect_key($data, array_flip(['name','description','visibility']));
            } else {
                $changes = ['name' => array_replace($row->name ?? [], ['ar'=>$data['name_ar'], 'en'=>$data['name_en']])];
                if ($section === 'games') {
                    $changes['rules'] = array_replace($row->rules ?? [], ['rules_ar'=>$data['text_ar'], 'rules_en'=>$data['text_en']]);
                } else {
                    $changes['description'] = array_replace($row->description ?? [], ['ar'=>$data['text_ar'], 'en'=>$data['text_en']]);
                }
            }
            $before = $row->only(array_keys($changes));
            $row->fill($changes);
            if ($row->isDirty()) {
                $row->save();
                $audit->record($request, 'content.'.$section.'.update', $row, $before, $row->only(array_keys($changes)));
            }
        });
        return back()->with('content_saved', true);
    }
}
