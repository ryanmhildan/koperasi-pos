<?php

namespace App\Models\Concerns;

use App\Support\Audit;

/**
 * Records create / update / delete of a model in the audit log, with old and new values for
 * every changed field (never passwords). Only changes made by a signed-in user are recorded,
 * so seeding demo data does not flood the log; console actions log themselves explicitly.
 *
 * A model can define auditLabel() ("produk") and auditName() ("Nasi Goreng (P0001)").
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            if (!auth()->check()) {
                return;
            }
            $values = collect($model->getAttributes())->except(array_merge(Audit::HIDDEN, [$model->getKeyName()]))->all();
            Audit::log($model->auditAction('created'), 'Menambah ' . $model->auditLabel() . ' ' . $model->auditName(), $model, ['baru' => $values]);
        });

        static::updated(function ($model) {
            if (!auth()->check()) {
                return;
            }
            $diff = Audit::diff($model);
            if ($diff === []) {
                return;
            }
            Audit::log($model->auditAction('updated'), 'Mengubah ' . $model->auditLabel() . ' ' . $model->auditName(), $model, $diff);
        });

        // Before the row goes: a user deleting their own account is still a valid "who" here.
        static::deleting(function ($model) {
            if (!auth()->check()) {
                return;
            }
            $values = collect($model->getAttributes())->except(Audit::HIDDEN)->all();
            Audit::log($model->auditAction('deleted'), 'Menghapus ' . $model->auditLabel() . ' ' . $model->auditName(), $model, ['lama' => $values]);
        });
    }

    public function auditAction(string $event): string
    {
        return \Illuminate\Support\Str::snake(class_basename($this)) . '.' . $event;
    }

    public function auditLabel(): string
    {
        return \Illuminate\Support\Str::lower(class_basename($this));
    }

    public function auditName(): string
    {
        return '#' . $this->getKey();
    }
}
