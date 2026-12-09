<?php

namespace App\Http\Controllers\Zwaj;

use App\Http\Requests\Zwaj\ProfileRequest;
use App\Models\UserNotification;
use App\Support\Zwaj\ProfileOptions;
use App\Support\Zwaj\ProfilePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends ZwajController
{
    public function show(Request $request, ProfilePresenter $presenter): JsonResponse
    {
        $profile = $request->user()->profile;
        if (! $profile) {
            return $this->fail('لم يتم استكمال الملف الشخصي بعد', 404);
        }

        return $this->ok('الملف الشخصي', $presenter->editable($profile));
    }

    public function store(ProfileRequest $request, ProfilePresenter $presenter): JsonResponse
    {
        $user = $request->user();
        if (! $user->isSeeker()) {
            return $this->fail('استكمال الملف متاح لحساب الرجل والمرأة', 403);
        }
        if ($user->profile) {
            return $this->fail('الملف موجود. استخدم تعديل الملف الشخصي', 409);
        }

        $profile = $user->profile()->create($this->attributes($request));
        UserNotification::create([
            'user_id' => $user->id,
            'title' => 'تم حفظ الملف',
            'body' => $profile->published
                ? 'ملفك منشور ويظهر للطرف الآخر في البحث.'
                : 'تم حفظ الملف دون نشره في البحث.',
        ]);

        return $this->ok('تم حفظ الملف', $presenter->editable($profile), 201);
    }

    public function update(ProfileRequest $request, ProfilePresenter $presenter): JsonResponse
    {
        $profile = $request->user()->profile;
        if (! $profile) {
            return $this->fail('أكمل الملف الشخصي أولاً', 404);
        }

        $profile->update($this->attributes($request));

        return $this->ok('تم تعديل الملف', $presenter->editable($profile->refresh()));
    }

    private function attributes(ProfileRequest $request): array
    {
        $data = $request->validated();

        return [
            'gender' => $request->user()->profileGender(),
            'display_name' => $data['display_name'],
            'birth_year' => $data['birth_year'],
            'city' => $data['city'],
            'district' => $data['district'] ?? null,
            'education' => $data['education'],
            'occupation' => $data['occupation'] ?? null,
            'marital_status' => $data['marital_status'],
            'religiosity' => $data['religiosity'],
            'bio' => $data['bio'] ?? null,
            'expectations' => $data['expectations'] ?? null,
            'published' => (bool) ($data['published'] ?? true),
            'details' => ProfileOptions::clean($data['details'] ?? []),
            'partner_prefs' => ProfileOptions::clean($data['partner_prefs'] ?? []),
        ];
    }
}
