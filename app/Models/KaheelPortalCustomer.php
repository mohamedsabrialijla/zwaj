<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Hash;

class KaheelPortalCustomer extends Model
{
    protected $table = 'kaheel_portal_customers';

    protected $fillable = [
        'email', 'password', 'name', 'name_ar', 'customer_type', 'mobile', 'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public static function authenticate(string $login, string $password): ?self
    {
        $login = mb_strtolower(trim($login));
        $row = static::query()
            ->where('is_active', true)
            ->whereRaw('LOWER(email) = ?', [$login])
            ->first();
        if (! $row || ! Hash::check($password, $row->password)) {
            return null;
        }

        return $row;
    }

    public function isIndividual(): bool
    {
        return $this->customer_type === 'individual';
    }
}
