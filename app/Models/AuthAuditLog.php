<?php

namespace App\Models;

use Database\Factories\AuthAuditLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'event_uuid',
    'actor_user_id',
    'subject_user_id',
    'subject_type',
    'subject_id',
    'action',
    'old_values',
    'new_values',
    'ip_address',
    'user_agent',
    'request_id',
])]
class AuthAuditLog extends Model
{
    /** @use HasFactory<AuthAuditLogFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }
}
