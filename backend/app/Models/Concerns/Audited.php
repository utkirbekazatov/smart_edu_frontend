<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;

// Kim, qachon, nimani o'zgartirganini yozib boradi (faqat kirgan foydalanuvchi amallari)
trait Audited
{
    public static function bootAudited(): void
    {
        static::created(fn ($m) => $m->audit('created'));
        static::updated(function ($m) {
            $changes = array_diff_key($m->getChanges(), array_flip(['updated_at', 'deleted_at']));
            if ($changes) {
                $m->audit('updated', $changes);
            }
        });
        static::deleted(fn ($m) => $m->audit(method_exists($m, 'trashed') ? 'archived' : 'deleted'));
        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($m) => $m->audit('restored'));
        }
    }

    public function auditName(): ?string
    {
        return $this->name;
    }

    public function audit(string $action, ?array $changes = null): void
    {
        if (! $user = auth()->user()) {
            return;
        }
        AuditLog::create([
            'center_id' => $this->center_id, 'user_id' => $user->id, 'user_name' => $user->name,
            'action' => $action, 'subject_type' => strtolower(class_basename($this)),
            'subject_id' => $this->id, 'subject_name' => $this->auditName(), 'details' => $changes,
        ]);
    }
}
