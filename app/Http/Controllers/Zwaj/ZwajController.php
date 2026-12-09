<?php

namespace App\Http\Controllers\Zwaj;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ZwajController extends Controller
{
    protected function ok(string $message, mixed $data = null, int $code = 200): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ], $code, [], JSON_UNESCAPED_UNICODE);
    }

    protected function fail(string $message, int $code = 422, mixed $errors = null): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ], $code, [], JSON_UNESCAPED_UNICODE);
    }

    protected function validated(Request $request, array $rules, array $messages = [], array $attributes = []): array
    {
        $validator = Validator::make($request->all(), $rules, array_merge([
            'required' => ':attribute مطلوب',
            'email' => 'البريد الإلكتروني غير صالح',
            'confirmed' => 'تأكيد :attribute غير مطابق',
            'min' => ':attribute أقصر من المطلوب',
            'max' => ':attribute أطول من المسموح',
            'integer' => ':attribute يجب أن يكون رقماً',
            'in' => ':attribute غير صالح',
            'exists' => ':attribute غير موجود',
            'unique' => ':attribute مستخدم من قبل',
        ], $messages), $attributes);

        if ($validator->fails()) {
            throw new HttpResponseException($this->fail('البيانات غير مكتملة', 422, $validator->errors()));
        }

        return $validator->validated();
    }
}
