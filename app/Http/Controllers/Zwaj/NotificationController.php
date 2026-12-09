<?php

namespace App\Http\Controllers\Zwaj;

use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends ZwajController
{
    public function index(Request $request): JsonResponse
    {
        $items = UserNotification::where('user_id', $request->user()->id)->latest()->limit(100)->get();

        return $this->ok('الإشعارات', [
            'unread_count' => $items->whereNull('read_at')->count(),
            'notifications' => $items->map(fn (UserNotification $item) => $this->payload($item))->values(),
        ]);
    }

    public function readAll(Request $request): JsonResponse
    {
        UserNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return $this->ok('تم تعليم كل الإشعارات كمقروءة', ['unread_count' => 0]);
    }

    public function read(Request $request, UserNotification $userNotification): JsonResponse
    {
        if ($userNotification->user_id !== $request->user()->id) {
            return $this->fail('الإشعار غير موجود', 404);
        }

        if (! $userNotification->read_at) {
            $userNotification->update(['read_at' => now()]);
        }

        return $this->ok('تم تعليم الإشعار كمقروء', $this->payload($userNotification->refresh()));
    }

    private function payload(UserNotification $item): array
    {
        return [
            'id' => $item->id,
            'title' => $item->title,
            'body' => $item->body,
            'read' => $item->read_at !== null,
            'created_at' => optional($item->created_at)->toIso8601String(),
        ];
    }
}
