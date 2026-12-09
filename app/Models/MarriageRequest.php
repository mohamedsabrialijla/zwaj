<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MarriageRequest extends Model
{
    public const BLOCKING = ['pending', 'accepted'];

    protected $fillable = [
        'requester_id',
        'requester_profile_id',
        'target_user_id',
        'target_profile_id',
        'message',
        'status',
    ];

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requester_id');
    }

    public function targetProfile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'target_profile_id');
    }

    public function requesterProfile(): BelongsTo
    {
        return $this->belongsTo(Profile::class, 'requester_profile_id');
    }

    public function statusLabel(): string
    {
        return [
            'pending' => 'قيد المراجعة',
            'accepted' => 'موافقة مبدئية',
            'declined' => 'تم الاعتذار',
            'withdrawn' => 'مسحوب',
            'cancelled' => 'ملغى',
            'closed' => 'مغلق',
        ][$this->status] ?? $this->status;
    }
}
