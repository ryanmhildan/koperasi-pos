<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Write an audit entry: Audit::log('cashout.approved', 'Menyetujui pencairan Rp 40.000 untuk Budi', $cashout).
 *
 * Inside a database transaction the entry is written in that transaction, so it is rolled
 * back together with the action it describes if that action fails.
 */
class Audit
{
    /** Fields never written to the log, on any model. */
    public const HIDDEN = ['password', 'remember_token', 'created_at', 'updated_at'];

    public static function log(string $action, string $description, ?Model $subject = null, ?array $changes = null, ?int $userId = null): AuditLog
    {
        return AuditLog::create([
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'description' => mb_substr($description, 0, 255),
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'changes' => $changes ?: null,
            'ip_address' => app()->runningInConsole() ? null : request()->ip(),
        ]);
    }

    /**
     * {"field": {"old": x, "new": y}}. Call it before save() (unsaved changes) or from an
     * "updated" model event (changes of the save in progress); after save() returns, the old
     * values are gone.
     */
    public static function diff(Model $model): array
    {
        $changes = $model->isDirty() ? $model->getDirty() : $model->getChanges();
        $diff = [];
        foreach ($changes as $field => $new) {
            if (in_array($field, self::HIDDEN, true)) {
                continue;
            }
            $diff[$field] = ['old' => $model->getOriginal($field), 'new' => $new];
        }
        if (array_key_exists('password', $changes)) {
            $diff['password'] = ['old' => '••••', 'new' => 'diganti'];
        }

        return $diff;
    }
}
