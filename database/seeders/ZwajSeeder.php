<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;

class ZwajSeeder extends Seeder
{
    public function run(): void
    {
        $man = $this->user('أحمد السبيعي', 'man@zwaj.test', 'man');
        $woman = $this->user('نورة القحطاني', 'woman@zwaj.test', 'woman');
        $womanJeddah = $this->user('سارة الغامدي', 'woman.jeddah@zwaj.test', 'woman');

        $this->profile($man, [
            'display_name' => 'أحمد',
            'birth_year' => 1992,
            'city' => 'الرياض',
            'district' => 'النرجس',
            'education' => 'بكالوريوس',
            'occupation' => 'مهندس',
            'marital_status' => 'أعزب/عزباء',
            'religiosity' => 'ملتزم',
            'bio' => 'أبحث عن زواج جاد ومستقر.',
            'expectations' => 'أسرة هادئة وتفاهم على القرارات.',
            'details' => [
                'tribal' => 'قبلي',
                'tribe' => 'سبيع',
                'nationality' => 'سعودي/ة',
                'region' => 'الوسطى',
                'height' => 178,
                'weight' => 78,
                'build' => 'متوسط/ة',
                'skin' => 'حنطي',
                'prayer' => 'محافظ/ة دائماً',
                'quran' => 'أجزاء',
                'beard' => 'ملتحٍ',
                'health' => 'سليم/ة',
                'smoking' => 'لا',
                'work_city' => 'الرياض',
                'sector' => 'خاص',
                'income' => '15,000 - 25,000',
                'housing' => 'إيجار',
                'children' => 0,
                'wants_children' => 'نعم',
                'polygamy' => 'لا أنوي التعدد',
                'relocate' => 'ممكن',
                'marriage_type' => 'زواج معلن',
                'family_size' => 6,
                'languages' => 'العربية، الإنجليزية',
            ],
            'partner_prefs' => [
                'age_min' => 22,
                'age_max' => 32,
                'city' => 'الرياض',
                'religiosity' => 'ملتزم',
                'education' => 'بكالوريوس',
                'smoking' => 'غير مدخن/ة فقط',
                'marital_status' => 'لم يسبق له/لها الزواج',
                'hijab' => 'حجاب ساتر',
                'children' => 'بدون أبناء',
            ],
        ]);

        $this->profile($woman, [
            'display_name' => 'نورة',
            'birth_year' => 1998,
            'city' => 'الرياض',
            'district' => 'الياسمين',
            'education' => 'بكالوريوس',
            'occupation' => 'معلمة',
            'marital_status' => 'أعزب/عزباء',
            'religiosity' => 'ملتزم',
            'bio' => 'أهتم بالقراءة والعائلة.',
            'expectations' => 'احترام متبادل واستقرار.',
            'details' => [
                'tribal' => 'قبلي',
                'nationality' => 'سعودي/ة',
                'region' => 'الوسطى',
                'height' => 162,
                'weight' => 58,
                'build' => 'متوسط/ة',
                'skin' => 'حنطي فاتح',
                'prayer' => 'محافظ/ة دائماً',
                'hijab' => 'حجاب ساتر',
                'health' => 'سليم/ة',
                'smoking' => 'لا',
                'employment_status' => 'تعمل',
                'sector' => 'حكومي',
                'income' => '8,000 - 15,000',
                'housing' => 'مع الأهل',
                'work_after' => 'أرغب بالعمل',
                'children' => 0,
                'wants_children' => 'نعم',
                'accept_polygamy' => 'لا',
                'relocate' => 'غير ممكن',
                'marriage_type' => 'زواج معلن',
                'family_size' => 7,
            ],
            'partner_prefs' => [
                'age_min' => 26,
                'age_max' => 40,
                'religiosity' => 'ملتزم',
                'education' => 'بكالوريوس',
                'smoking' => 'غير مدخن/ة فقط',
                'marital_status' => 'لم يسبق له/لها الزواج',
                'beard' => 'ملتحٍ',
                'children' => 'بدون أبناء',
                'residence_scope' => 'مدينتي الحالية فقط',
            ],
        ]);

        $this->profile($womanJeddah, [
            'display_name' => 'سارة',
            'birth_year' => 1995,
            'city' => 'جدة',
            'education' => 'ماجستير',
            'occupation' => 'صيدلانية',
            'marital_status' => 'مطلق/مطلقة',
            'religiosity' => 'معتدل',
            'details' => [
                'tribal' => 'غير قبلي',
                'nationality' => 'سعودي/ة',
                'region' => 'الغربية',
                'height' => 168,
                'prayer' => 'غالباً',
                'hijab' => 'حجاب',
                'health' => 'سليم/ة',
                'smoking' => 'لا',
                'employment_status' => 'تعمل',
                'sector' => 'خاص',
                'children' => 1,
                'accept_polygamy' => 'لا',
                'relocate' => 'ممكن',
                'marriage_type' => 'زواج معلن',
            ],
            'partner_prefs' => [
                'age_min' => 28,
                'age_max' => 45,
                'education' => 'بكالوريوس',
                'smoking' => 'غير مدخن/ة فقط',
            ],
        ]);
    }

    private function user(string $name, string $email, string $type): User
    {
        return User::updateOrCreate(['email' => $email], [
            'name' => $name,
            'password' => 'Zwaj@2026',
            'account_type' => $type,
            'gender' => $type === 'man' ? 'male' : 'female',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
    }

    private function profile(User $user, array $data): void
    {
        Profile::updateOrCreate(['owner_id' => $user->id], [
            'gender' => $user->profileGender(),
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
            'published' => true,
            'details' => $data['details'],
            'partner_prefs' => $data['partner_prefs'],
        ]);
    }
}
