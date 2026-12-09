<?php

namespace App\Http\Controllers\Zwaj;

use App\Models\MarriageRequest;
use App\Models\Profile;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MarriageRequestController extends ZwajController
{
    public function index(Request $request): JsonResponse
    {
        $requests = MarriageRequest::with('targetProfile')
            ->where('requester_id', $request->user()->id)
            ->latest()
            ->get()
            ->map(fn (MarriageRequest $item) => $this->payload($item));

        $blocking = $requests->first(fn (array $item) => in_array($item['status'], MarriageRequest::BLOCKING, true));

        return $this->ok('قائمة الطلبات', [
            'can_submit' => $request->user()->profile !== null && $blocking === null,
            'requests' => $requests->values(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $profile = $user->profile;
        if (! $profile) {
            return $this->fail('يرجى إنشاء ملفك أولاً', 422);
        }

        $data = $this->validated($request, [
            'partner_id' => ['required', 'integer'],
            'message' => ['nullable', 'string', 'max:500'],
        ], [], [
            'partner_id' => 'الشريك',
            'message' => 'ملاحظة للإدارة',
        ]);

        $target = Profile::where('published', true)->find($data['partner_id']);
        if (! $target || $target->owner_id === $user->id || $target->gender !== $user->oppositeGender()) {
            return $this->fail('هذا الملف غير متاح لطلب الزواج', 404);
        }

        $active = MarriageRequest::where('requester_id', $user->id)
            ->whereIn('status', MarriageRequest::BLOCKING)
            ->exists();

        if ($active) {
            return $this->fail('لديك طلب نشط؛ اسحبه أو ألغه قبل تقديم طلب جديد', 422);
        }

        $marriageRequest = MarriageRequest::create([
            'requester_id' => $user->id,
            'requester_profile_id' => $profile->id,
            'target_user_id' => $target->owner_id,
            'target_profile_id' => $target->id,
            'message' => $data['message'] ?? null,
            'status' => 'pending',
        ]);

        UserNotification::create([
            'user_id' => $user->id,
            'title' => 'تم تقديم طلب الزواج',
            'body' => 'أُرسل طلبك بخصوص '.$target->display_name.' إلى الإدارة وهو قيد المراجعة.',
        ]);

        return $this->ok('تم تقديم طلب الزواج للإدارة', $this->payload($marriageRequest->load('targetProfile')), 201);
    }

    public function withdraw(Request $request, MarriageRequest $marriageRequest): JsonResponse
    {
        return $this->close($request, $marriageRequest, 'withdrawn', 'تم سحب الطلب', 'تم سحب طلب الزواج ويمكنك تقديم طلب جديد.');
    }

    public function cancel(Request $request, MarriageRequest $marriageRequest): JsonResponse
    {
        return $this->close($request, $marriageRequest, 'cancelled', 'تم إلغاء الطلب', 'تم إلغاء طلب الزواج ويمكنك تقديم طلب جديد.');
    }

    private function close(Request $request, MarriageRequest $marriageRequest, string $status, string $message, string $body): JsonResponse
    {
        if ($marriageRequest->requester_id !== $request->user()->id) {
            return $this->fail('الطلب غير موجود', 404);
        }

        if (! in_array($marriageRequest->status, MarriageRequest::BLOCKING, true)) {
            return $this->fail('لا يمكن سحب هذا الطلب في حالته الحالية', 422);
        }

        $marriageRequest->update(['status' => $status]);

        UserNotification::create([
            'user_id' => $request->user()->id,
            'title' => $message,
            'body' => $body,
        ]);

        return $this->ok($message, $this->payload($marriageRequest->fresh('targetProfile')));
    }

    private function payload(MarriageRequest $request): array
    {
        $target = $request->targetProfile;

        return [
            'id' => $request->id,
            'status' => $request->status,
            'status_label' => $request->statusLabel(),
            'message' => $request->message,
            'partner' => $target ? [
                'id' => $target->id,
                'display_name' => $target->display_name,
                'age' => $target->age(),
                'city' => $target->city,
                'education' => $target->education,
                'marital_status' => $target->marital_status,
            ] : null,
            'created_at' => optional($request->created_at)->toIso8601String(),
        ];
    }
}
