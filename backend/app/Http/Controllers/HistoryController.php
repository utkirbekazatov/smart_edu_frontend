<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Course;
use App\Models\Group;
use App\Models\Membership;
use Illuminate\Http\Request;

// Arxiv va amallar tarixi: faqat owner
class HistoryController extends Controller
{
    private function center(Request $request): int
    {
        $m = self::primary($request->user());
        abort_unless($m?->role === 'owner', 403, 'Bu amal faqat egasi (owner) uchun');

        return $m->center_id;
    }

    public function audit(Request $request)
    {
        return AuditLog::where('center_id', $this->center($request))->latest('id')->limit(200)->get();
    }

    public function archive(Request $request)
    {
        $center = $this->center($request);
        $rows = collect()
            ->concat(Membership::onlyTrashed()->with('user:id,name,email')->where('center_id', $center)->get()
                ->map(fn ($m) => ['type' => 'member', 'id' => $m->id, 'kind' => $m->role, 'name' => $m->user->name, 'detail' => $m->user->email, 'archived_at' => $m->deleted_at]));
        foreach (['group' => Group::class, 'course' => Course::class] as $type => $model) {
            $rows = $rows->concat($model::onlyTrashed()->where('center_id', $center)->get()
                ->map(fn ($r) => ['type' => $type, 'id' => $r->id, 'kind' => $type, 'name' => $r->name, 'detail' => null, 'archived_at' => $r->deleted_at]));
        }

        return $rows->sortByDesc('archived_at')->values();
    }

    public function restore(Request $request, string $type, int $id)
    {
        $model = ['member' => Membership::class, 'group' => Group::class, 'course' => Course::class][$type];
        $row = $model::onlyTrashed()->where('center_id', $this->center($request))->findOrFail($id);
        // Kursi arxivda bo'lgan guruhni yolg'iz tiklab bo'lmaydi
        abort_if($type === 'group' && Course::onlyTrashed()->whereKey($row->course_id)->exists(), 422, 'Avval guruhning kursini tiklang');
        $row->restore();

        return ['message' => 'Tiklandi'];
    }
}
