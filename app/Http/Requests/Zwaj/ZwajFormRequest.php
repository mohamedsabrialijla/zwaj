<?php

namespace App\Http\Requests\Zwaj;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class ZwajFormRequest extends FormRequest
{
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'البيانات غير مكتملة',
            'errors' => $validator->errors(),
        ], 422, [], JSON_UNESCAPED_UNICODE));
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute مطلوب',
            'email' => 'البريد الإلكتروني غير صالح',
            'confirmed' => 'تأكيد :attribute غير مطابق',
            'unique' => ':attribute مستخدم من قبل',
            'min.string' => ':attribute يجب ألا يقل عن :min حروف',
            'max.string' => ':attribute يجب ألا يزيد عن :max حرفاً',
            'integer' => ':attribute يجب أن يكون رقماً',
            'between' => ':attribute خارج النطاق المسموح',
            'in' => ':attribute غير صالح',
            'boolean' => ':attribute يجب أن يكون نعم أو لا',
        ];
    }
}
