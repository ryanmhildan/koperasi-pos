<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One audit entry. Append-only: there is no update or delete path in the app. */
class AuditLog extends Model
{
    protected $primaryKey = 'audit_id';

    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'action', 'description', 'subject_type', 'subject_id', 'changes', 'ip_address'];

    protected $casts = [
        'changes' => 'array',
        'created_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
