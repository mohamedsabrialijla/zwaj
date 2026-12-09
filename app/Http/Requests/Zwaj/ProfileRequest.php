<?php

namespace App\Http\Requests\Zwaj;

use App\Support\Zwaj\ProfileOptions;
use Illuminate\Contracts\Validation\Validator;

class ProfileRequest extends ZwajFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'published' => $this->has('published') ? $this->boolean('published') : true,
            'details' => $this->blankToNull($this->input('details', [])),
            'partner_prefs' => $this->blankToNull($this->input('partner_prefs', [])),
        ]);
    }

    public function rules(): array
    {
        $gender = $this->user()?->profileGender() ?? 'male';

        return ProfileOptions::rulesFor($gender);
    }

    public function attributes(): array
    {
        return ProfileOptions::attributes();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $details = $this->input('details', []);
            $prefs = $this->input('partner_prefs', []);

            if (isset($prefs['age_min'], $prefs['age_max']) && $prefs['age_min'] !== null && $prefs['age_max'] !== null && $prefs['age_min'] > $prefs['age_max']) {
                $validator->errors()->add('partner_prefs.age_max', 'أكبر عمر يجب أن يكون أكبر من أصغر عمر');
            }

            if (isset($prefs['height_min'], $prefs['height_max']) && $prefs['height_min'] !== null && $prefs['height_max'] !== null && $prefs['height_min'] > $prefs['height_max']) {
                $validator->errors()->add('partner_prefs.height_max', 'أكبر طول يجب أن يكون أكبر من أقل طول');
            }

            if (isset($details['children'], $details['daughters']) && $details['daughters'] !== null && $details['children'] !== null && $details['daughters'] > $details['children']) {
                $validator->errors()->add('details.daughters', 'عدد البنات لا يمكن أن يتجاوز عدد الأبناء');
            }
        });
    }

    private function blankToNull(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        foreach ($values as $key => $value) {
            if ($value === '') {
                $values[$key] = null;
            }
        }

        return $values;
    }
}
