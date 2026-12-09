<?php

namespace App\Support\Zwaj;

use Illuminate\Validation\Rule;

class ProfileOptions
{
    public const CITIES = [
        'الرياض', 'جدة', 'مكة المكرمة', 'المدينة المنورة', 'الدمام', 'الخبر',
        'الطائف', 'أبها', 'تبوك', 'بريدة', 'حائل', 'جازان', 'نجران',
    ];

    public const EDUCATION = ['ثانوي', 'دبلوم', 'بكالوريوس', 'ماجستير', 'دكتوراه'];

    public const MARITAL = ['أعزب/عزباء', 'مطلق/مطلقة', 'أرمل/أرملة', 'متزوج'];

    public const RELIGIOSITY = ['ملتزم', 'محافظ', 'معتدل'];

    public const ANY = 'لا يهم';

    public static function detailGroups(): array
    {
        return [
            [
                'title' => 'النسب والأصل',
                'fields' => [
                    self::select('tribal', 'النسب', ['قبلي', 'غير قبلي'], true),
                    self::text('tribe', 'القبيلة / العائلة (اختياري)'),
                    self::select('nationality', 'الجنسية', ['سعودي/ة', 'سعودي/ة من أم غير سعودية', 'مقيم/ة'], true),
                    self::text('nationality_name', 'اسم الجنسية بالتحديد (اختياري)'),
                    self::select('region', 'المنطقة الأصلية', ['الوسطى', 'الغربية', 'الشرقية', 'الشمالية', 'الجنوبية']),
                ],
            ],
            [
                'title' => 'المظهر',
                'fields' => [
                    self::number('height', 'الطول', 120, 220, true, 'سم'),
                    self::number('weight', 'الوزن', 35, 250, false, 'كجم'),
                    self::select('build', 'البنية', ['نحيف/ة', 'متوسط/ة', 'رياضي/ة', 'ممتلئ/ة']),
                    self::select('skin', 'لون البشرة', ['أبيض', 'حنطي فاتح', 'حنطي', 'أسمر']),
                ],
            ],
            [
                'title' => 'الدين والالتزام',
                'fields' => [
                    self::select('prayer', 'المحافظة على الصلاة', ['محافظ/ة دائماً', 'غالباً', 'أحياناً'], true),
                    self::select('quran', 'حفظ القرآن', ['لا', 'أجزاء', 'نصف القرآن فأكثر', 'حافظ/ة كاملاً']),
                    self::select('hijab', 'الحجاب', ['نقاب', 'حجاب ساتر', 'حجاب'], false, 'female'),
                    self::select('beard', 'اللحية', ['ملتحٍ', 'خفيفة', 'بدون'], false, 'male'),
                ],
            ],
            [
                'title' => 'الصحة والعادات',
                'fields' => [
                    self::select('health', 'الحالة الصحية', ['سليم/ة', 'مرض مزمن مستقر', 'إعاقة بسيطة'], true),
                    self::text('health_note', 'توضيح الحالة الصحية (اختياري)', 500),
                    self::select('smoking', 'التدخين', ['لا', 'نعم', 'أحياناً'], true),
                ],
            ],
            [
                'title' => 'العمل والمال',
                'fields' => [
                    self::text('work_city', 'مدينة العمل', 80),
                    self::select('employment_status', 'الوضع الوظيفي', ['تعمل', 'ربة منزل', 'طالبة', 'لا تعمل'], false, 'female'),
                    self::select('sector', 'قطاع العمل', ['حكومي', 'خاص', 'عسكري', 'أعمال حرة', 'طالب/ة', 'لا يعمل/ربة منزل']),
                    self::select('income', 'الدخل الشهري', ['أقل من 8,000', '8,000 - 15,000', '15,000 - 25,000', 'أكثر من 25,000', 'أفضل عدم الذكر']),
                    self::select('housing', 'السكن الحالي', ['ملك', 'إيجار', 'مع الأهل']),
                    self::select('work_after', 'العمل بعد الزواج', ['أرغب بالعمل', 'لا أرغب', 'حسب الاتفاق'], false, 'female'),
                ],
            ],
            [
                'title' => 'الأسرة والزواج',
                'fields' => [
                    self::number('children', 'عدد الأبناء', 0, 30),
                    self::text('children_ages', 'أعمار الأبناء بالسنوات (مثال: 4، 8، 12)'),
                    self::number('daughters', 'عدد البنات من الأبناء', 0, 30),
                    self::select('wants_children', 'الرغبة في الإنجاب', ['نعم', 'لا', 'لاحقاً']),
                    self::select('polygamy', 'التعدد', ['أرغب بزوجة ثانية', 'لا أنوي التعدد'], false, 'male'),
                    self::select('accept_polygamy', 'هل تقبلين الزواج من رجل متزوج؟', ['نعم', 'لا'], false, 'female'),
                    self::select('relocate', 'الانتقال لمدينة أخرى', ['ممكن', 'غير ممكن']),
                    self::select('marriage_type', 'نوع الزواج', ['زواج معلن', 'مسيار']),
                    self::number('family_size', 'عدد أفراد الأسرة', 1, 30),
                    self::text('languages', 'اللغات'),
                    self::text('hobbies', 'الاهتمامات والهوايات'),
                ],
            ],
        ];
    }

    public static function prefGroups(): array
    {
        $any = self::ANY;

        return [
            [
                'title' => 'العمر والمكان',
                'fields' => [
                    self::number('age_min', 'أصغر عمر', 18, 80, false, 'سنة'),
                    self::number('age_max', 'أكبر عمر', 18, 80, false, 'سنة'),
                    self::text('city', 'مدينة الشريك', 80),
                    self::select('relocate', 'تقبّل الانتقال', [$any, 'ممكن', 'غير ممكن']),
                    self::select('residence_scope', 'مدن السكن المقبولة بعد الزواج', ['كل المدن', 'مدن محددة', 'مدينتي الحالية فقط'], false, 'female'),
                    self::text('residence_cities', 'المدن المحددة للسكن', 500, 'female'),
                ],
            ],
            [
                'title' => 'النسب والأصل',
                'fields' => [
                    self::select('tribal', 'النسب', [$any, 'قبلي', 'غير قبلي']),
                    self::select('nationality', 'الجنسية المطلوبة', [$any, 'سعودي/ة', 'سعودي/ة من أم غير سعودية', 'مقيم/ة']),
                    self::text('nationality_name', 'اسم الجنسية المطلوبة بالتحديد (اختياري)'),
                    self::select('region', 'المنطقة', [$any, 'الوسطى', 'الغربية', 'الشرقية', 'الشمالية', 'الجنوبية']),
                ],
            ],
            [
                'title' => 'المظهر',
                'fields' => [
                    self::number('height_min', 'أقل طول', 120, 220, false, 'سم'),
                    self::number('height_max', 'أكبر طول', 120, 220, false, 'سم'),
                    self::select('build', 'البنية', [$any, 'نحيف/ة', 'متوسط/ة', 'رياضي/ة', 'ممتلئ/ة']),
                    self::select('skin', 'لون البشرة', [$any, 'أبيض', 'حنطي فاتح', 'حنطي', 'أسمر']),
                ],
            ],
            [
                'title' => 'الدين والعادات',
                'fields' => [
                    self::select('religiosity', 'مستوى التدين', [$any, 'ملتزم', 'محافظ', 'معتدل']),
                    self::select('prayer', 'الصلاة', [$any, 'محافظ/ة دائماً', 'غالباً']),
                    self::select('hijab', 'الحجاب', [$any, 'نقاب', 'حجاب ساتر', 'حجاب'], false, 'male'),
                    self::select('beard', 'اللحية', [$any, 'ملتحٍ', 'خفيفة', 'بدون'], false, 'female'),
                    self::select('smoking', 'التدخين', [$any, 'غير مدخن/ة فقط']),
                ],
            ],
            [
                'title' => 'التعليم والعمل',
                'fields' => [
                    self::select('education', 'أدنى مؤهل', array_merge([$any], self::EDUCATION)),
                    self::select('sector', 'قطاع العمل', [$any, 'حكومي', 'خاص', 'عسكري', 'أعمال حرة']),
                    self::select('work_after', 'عمل الزوجة', [$any, 'أوافق', 'لا أوافق'], false, 'male'),
                    self::select('income', 'أدنى دخل', [$any, '8,000 فأكثر', '15,000 فأكثر', '25,000 فأكثر'], false, 'female'),
                ],
            ],
            [
                'title' => 'الحالة والأسرة',
                'fields' => [
                    self::select('marital_status', 'الحالة الاجتماعية', [$any, 'لم يسبق له/لها الزواج', 'مطلق/ة', 'أرمل/ة']),
                    self::select('children', 'وجود أبناء', [$any, 'بدون أبناء', 'أقبل بوجود أبناء']),
                    self::select('accept_polygamy', 'أقبل أن أكون زوجة ثانية', [$any, 'أقبل', 'لا أقبل'], false, 'female'),
                    self::select('health', 'الحالة الصحية', [$any, 'سليم/ة فقط', 'أقبل الحالات المستقرة']),
                ],
            ],
            [
                'title' => 'تفاصيل إضافية',
                'fields' => [
                    self::text('must_have', 'صفات أساسية لا أتنازل عنها', 1000),
                    self::text('deal_breakers', 'أمور لا أقبلها', 1000),
                    self::text('notes', 'وصف الشريك المطلوب', 1000),
                ],
            ],
        ];
    }

    public static function rulesFor(string $gender): array
    {
        $rules = [
            'display_name' => ['required', 'string', 'max:120'],
            'birth_year' => ['required', 'integer', 'between:1940,'.(now()->year - 18)],
            'city' => ['required', 'string', Rule::in(self::CITIES)],
            'district' => ['nullable', 'string', 'max:120'],
            'education' => ['required', 'string', Rule::in(self::EDUCATION)],
            'occupation' => ['nullable', 'string', 'max:120'],
            'marital_status' => ['required', 'string', Rule::in(self::MARITAL)],
            'religiosity' => ['required', 'string', Rule::in(self::RELIGIOSITY)],
            'bio' => ['nullable', 'string', 'max:2000'],
            'expectations' => ['nullable', 'string', 'max:2000'],
            'published' => ['sometimes', 'boolean'],
            'details' => ['required', 'array'],
            'partner_prefs' => ['nullable', 'array'],
        ];

        foreach (self::detailGroups() as $group) {
            foreach ($group['fields'] as $field) {
                $rules['details.'.$field['key']] = self::fieldRules($field, $gender, false);
            }
        }

        foreach (self::prefGroups() as $group) {
            foreach ($group['fields'] as $field) {
                $rules['partner_prefs.'.$field['key']] = self::fieldRules($field, $gender, true);
            }
        }

        return $rules;
    }

    public static function attributes(): array
    {
        $attributes = [
            'display_name' => 'الاسم في الملف',
            'birth_year' => 'سنة الميلاد',
            'city' => 'مدينة السكن',
            'district' => 'الحي',
            'education' => 'المؤهل العلمي',
            'occupation' => 'المهنة',
            'marital_status' => 'الحالة الاجتماعية',
            'religiosity' => 'مستوى التدين',
            'bio' => 'معلومات إضافية',
            'expectations' => 'توقعات الحياة الزوجية',
            'published' => 'نشر الملف',
            'details' => 'المواصفات',
            'partner_prefs' => 'الرغبات في الشريك',
        ];

        foreach (self::detailGroups() as $group) {
            foreach ($group['fields'] as $field) {
                $attributes['details.'.$field['key']] = $field['label'];
            }
        }

        foreach (self::prefGroups() as $group) {
            foreach ($group['fields'] as $field) {
                $attributes['partner_prefs.'.$field['key']] = $field['label'];
            }
        }

        return $attributes;
    }

    public static function catalog(): array
    {
        return [
            'account_types' => [
                ['value' => 'man', 'label' => 'رجل'],
                ['value' => 'woman', 'label' => 'امرأة'],
            ],
            'cities' => self::CITIES,
            'education' => self::EDUCATION,
            'marital_status' => self::MARITAL,
            'religiosity' => self::RELIGIOSITY,
            'sort' => [
                ['value' => 'match', 'label' => 'الأعلى توافقاً'],
                ['value' => 'newest', 'label' => 'الأحدث'],
                ['value' => 'youngest', 'label' => 'الأصغر سناً'],
            ],
            'filters' => ['q', 'city', 'marital_status', 'tribal', 'education', 'religiosity', 'nationality', 'non_smoker', 'min_age', 'max_age', 'min_height', 'max_height', 'sort', 'page'],
            'basic_fields' => [
                self::text('display_name', 'الاسم في الملف', 120, null, true),
                self::number('birth_year', 'سنة الميلاد', 1940, now()->year - 18, true),
                self::select('city', 'مدينة السكن', self::CITIES, true),
                self::text('district', 'الحي (اختياري)'),
                self::select('education', 'المؤهل العلمي', self::EDUCATION, true),
                self::text('occupation', 'المهنة'),
                self::select('marital_status', 'الحالة الاجتماعية', self::MARITAL, true),
                self::select('religiosity', 'مستوى التدين', self::RELIGIOSITY, true),
                self::text('bio', 'معلومات إضافية ترغبون ذكرها', 2000),
                self::text('expectations', 'توقعات الحياة الزوجية', 2000),
                ['key' => 'published', 'label' => 'نشر الملف وإتاحته في البحث', 'type' => 'boolean'],
            ],
            'detail_groups' => self::detailGroups(),
            'partner_pref_groups' => self::prefGroups(),
        ];
    }

    public static function clean(array $values): array
    {
        return array_filter($values, fn ($value) => $value !== null && $value !== '');
    }

    private static function fieldRules(array $field, string $gender, bool $pref): array
    {
        if (! empty($field['only']) && $field['only'] !== $gender) {
            return ['exclude'];
        }

        $rules = [(! empty($field['required']) && ! $pref) ? 'required' : 'nullable'];

        if ($field['type'] === 'number') {
            $rules[] = 'integer';
            $rules[] = 'between:'.$field['min'].','.$field['max'];
        } elseif ($field['type'] === 'select') {
            $rules[] = Rule::in($field['options']);
        } else {
            $rules[] = 'string';
            $rules[] = 'max:'.($field['max'] ?? 500);
        }

        return $rules;
    }

    private static function select(string $key, string $label, array $options, bool $required = false, ?string $only = null): array
    {
        return array_filter([
            'key' => $key,
            'label' => $label,
            'type' => 'select',
            'options' => $options,
            'required' => $required,
            'only' => $only,
        ], fn ($value) => $value !== null && $value !== false);
    }

    private static function text(string $key, string $label, int $max = 255, ?string $only = null, bool $required = false): array
    {
        return array_filter([
            'key' => $key,
            'label' => $label,
            'type' => 'text',
            'max' => $max,
            'required' => $required,
            'only' => $only,
        ], fn ($value) => $value !== null && $value !== false);
    }

    private static function number(string $key, string $label, int $min, int $max, bool $required = false, ?string $unit = null, ?string $only = null): array
    {
        return array_filter([
            'key' => $key,
            'label' => $label,
            'type' => 'number',
            'min' => $min,
            'max' => $max,
            'unit' => $unit,
            'required' => $required,
            'only' => $only,
        ], fn ($value) => $value !== null && $value !== false);
    }
}
