<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Profile extends Model
{
    protected $fillable = [
        'owner_id',
        'gender',
        'display_name',
        'birth_year',
        'city',
        'district',
        'education',
        'occupation',
        'marital_status',
        'religiosity',
        'bio',
        'expectations',
        'published',
        'details',
        'partner_prefs',
    ];

    protected function casts(): array
    {
        return [
            'birth_year' => 'integer',
            'published' => 'boolean',
            'details' => 'array',
            'partner_prefs' => 'array',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function likes(): HasMany
    {
        return $this->hasMany(ProfileLike::class);
    }

    public function age(): int
    {
        return (int) now()->year - (int) $this->birth_year;
    }
}
