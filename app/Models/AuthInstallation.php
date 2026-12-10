<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthInstallation extends Model
{
    protected $primaryKey = 'id';

    public $incrementing = false;

    protected function casts(): array
    {
        return [
            'initialized_at' => 'datetime',
        ];
    }

    public function initialAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initial_admin_user_id');
    }
}
