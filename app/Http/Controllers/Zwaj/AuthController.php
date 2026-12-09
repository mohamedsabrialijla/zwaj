<?php

namespace App\Http\Controllers\Zwaj;

use App\Models\PasswordResetCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class AuthController extends ZwajController
{
    public function register(Request $request): JsonResponse
    {
        $data = $this->validated($request, [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:191', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'account_type' => ['required', 'in:man,woman'],
        ], [], [
            'name' => 'الاسم الكامل',
            'email' => 'البريد الإلكتروني',
            'password' => 'كلمة المرور',
            'account_type' => 'صفة الحساب',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'account_type' => $data['account_type'],
            'gender' => $data['account_type'] === 'man' ? 'male' : 'female',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        return $this->ok('تم إنشاء الحساب', $this->session($user), 201);
    }

    public function login(Request $request): JsonResponse
    {
        $data = $this->validated($request, [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [], [
            'email' => 'البريد الإلكتروني',
            'password' => 'كلمة المرور',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            return $this->fail('البريد الإلكتروني أو كلمة المرور غير صحيحة', 401);
        }

        if ($user->status === 'not_active') {
            return $this->fail('الحساب موقوف', 403);
        }

        if (! $user->isSeeker()) {
            return $this->fail('هذا الحساب غير مخصص لتطبيق الشركاء', 403);
        }

        return $this->ok('تم تسجيل الدخول', $this->session($user));
    }

    public function me(Request $request): JsonResponse
    {
        return $this->ok('بيانات الحساب', $this->account($request->user()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->ok('تم تسجيل الخروج');
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $this->validated($request, [
            'email' => ['required', 'email'],
        ], [], ['email' => 'البريد الإلكتروني']);

        $user = User::where('email', $data['email'])->first();
        $payload = null;

        if ($user && $user->isSeeker()) {
            $code = (string) random_int(100000, 999999);
            PasswordResetCode::where('email', $user->email)->delete();
            PasswordResetCode::create([
                'email' => $user->email,
                'code' => Hash::make($code),
                'expires_at' => now()->addMinutes(15),
            ]);

            try {
                Mail::raw("رمز استعادة كلمة المرور في زوجني: {$code}\nصالح لمدة 15 دقيقة.", function ($message) use ($user) {
                    $message->to($user->email)->subject('استعادة كلمة المرور — زوجني');
                });
            } catch (\Throwable $e) {
                report($e);
            }

            if (config('app.debug')) {
                $payload = ['reset_code' => $code];
            }
        }

        return $this->ok('إذا كان البريد مسجلاً فسيصلك رمز الاستعادة خلال دقائق', $payload);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $this->validated($request, [
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], [
            'email' => 'البريد الإلكتروني',
            'code' => 'رمز الاستعادة',
            'password' => 'كلمة المرور الجديدة',
        ]);

        $reset = PasswordResetCode::where('email', $data['email'])->latest('id')->first();

        if (! $reset || $reset->expires_at->isPast() || ! Hash::check($data['code'], $reset->code)) {
            return $this->fail('رمز الاستعادة غير صحيح أو منتهي', 422);
        }

        $user = User::where('email', $data['email'])->first();
        if (! $user) {
            return $this->fail('رمز الاستعادة غير صحيح أو منتهي', 422);
        }

        $user->password = $data['password'];
        $user->save();
        $user->tokens()->delete();
        $reset->delete();

        return $this->ok('تم تحديث كلمة المرور', $this->session($user));
    }

    private function session(User $user): array
    {
        return [
            'token' => $user->createToken('mobile')->plainTextToken,
            'token_type' => 'Bearer',
            'account' => $this->account($user),
        ];
    }

    private function account(User $user): array
    {
        $user->loadMissing('profile');

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'account_type' => $user->account_type,
            'account_type_label' => $user->account_type === 'woman' ? 'امرأة' : 'رجل',
            'gender' => $user->profileGender(),
            'profile_completed' => $user->profile !== null,
            'profile_id' => $user->profile?->id,
            'published' => (bool) $user->profile?->published,
        ];
    }
}
