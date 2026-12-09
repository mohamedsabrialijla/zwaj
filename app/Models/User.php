<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'account_type',
        'gender',
        'status',
        'email_verified_at',
        'mobile',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'pwd',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class, 'owner_id');
    }

    public function marriageRequests(): HasMany
    {
        return $this->hasMany(MarriageRequest::class, 'requester_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(UserNotification::class);
    }

    public function profileGender(): ?string
    {
        return match ($this->account_type) {
            'man' => 'male',
            'woman' => 'female',
            default => null,
        };
    }

    public function oppositeGender(): ?string
    {
        return match ($this->account_type) {
            'man' => 'female',
            'woman' => 'male',
            default => null,
        };
    }

    public function isSeeker(): bool
    {
        return in_array($this->account_type, ['man', 'woman'], true);
    }
}
