<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DemoRegistrationRequest extends Model
{
    protected $fillable = [
        'role',
        'first_name',
        'last_name',
        'email',
        'pending_email',
        'phone',
        'password_hash',
        'approval_token_hash',
        'status',
        'expires_at',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'immutable_datetime',
            'decided_at' => 'immutable_datetime',
        ];
    }
}
