<?php

namespace App\Support\Zwaj;

use App\Models\Profile;

class ProfilePresenter
{
    public function __construct(private Compatibility $compatibility) {}

    public function editable(Profile $profile): array
    {
        return [
            'id' => $profile->id,
            'gender' => $profile->gender,
            'display_name' => $profile->display_name,
            'birth_year' => $profile->birth_year,
            'age' => $profile->age(),
            'city' => $profile->city,
            'district' => $profile->district,
            'education' => $profile->education,
            'occupation' => $profile->occupation,
            'marital_status' => $profile->marital_status,
            'religiosity' => $profile->religiosity,
            'bio' => $profile->bio,
            'expectations' => $profile->expectations,
            'published' => $profile->published,
            'details' => $profile->details ?? [],
            'partner_prefs' => $profile->partner_prefs ?? [],
        ];
    }

    public function card(Profile $profile, ?int $score, bool $liked, bool $requested): array
    {
        $details = $profile->details ?? [];

        return [
            'id' => $profile->id,
            'display_name' => $profile->display_name,
            'gender' => $profile->gender,
            'age' => $profile->age(),
            'birth_year' => $profile->birth_year,
            'city' => $profile->city,
            'district' => $profile->district,
            'education' => $profile->education,
            'occupation' => $profile->occupation,
            'marital_status' => $profile->marital_status,
            'religiosity' => $profile->religiosity,
            'tribal' => $details['tribal'] ?? null,
            'nationality' => $details['nationality'] ?? null,
            'compatibility' => $score,
            'compatibility_label' => $this->compatibility->label($score),
            'is_liked' => $liked,
            'request_sent' => $requested,
        ];
    }

    public function detail(Profile $profile, Profile $viewer, bool $liked, bool $requested): array
    {
        $score = $this->compatibility->score($viewer, $profile);

        return array_merge($this->card($profile, $score, $liked, $requested), [
            'bio' => $profile->bio,
            'expectations' => $profile->expectations,
            'details' => $profile->details ?? [],
            'partner_prefs' => $profile->partner_prefs ?? [],
            'sections' => $this->sections($profile),
        ]);
    }

    public function sections(Profile $profile): array
    {
        $sections = [[
            'title' => 'البيانات الأساسية',
            'items' => $this->items([
                'الاسم' => $profile->display_name,
                'العمر' => $profile->age().' سنة',
                'مدينة السكن' => $profile->city,
                'الحي' => $profile->district,
                'المؤهل العلمي' => $profile->education,
                'المهنة' => $profile->occupation,
                'الحالة الاجتماعية' => $profile->marital_status,
                'مستوى التدين' => $profile->religiosity,
            ]),
        ]];

        $details = $profile->details ?? [];
        foreach (ProfileOptions::detailGroups() as $group) {
            $items = [];
            foreach ($group['fields'] as $field) {
                if (! empty($field['only']) && $field['only'] !== $profile->gender) {
                    continue;
                }
                $value = $details[$field['key']] ?? null;
                if ($value === null || $value === '') {
                    continue;
                }
                $text = (string) $value;
                if (! empty($field['unit'])) {
                    $text .= ' '.$field['unit'];
                }
                $items[] = ['label' => $field['label'], 'value' => $text];
            }
            if ($items !== []) {
                $sections[] = ['title' => $group['title'], 'items' => $items];
            }
        }

        if ($profile->bio) {
            $sections[] = ['title' => 'عن نفسي', 'items' => [['label' => 'معلومات إضافية', 'value' => $profile->bio]]];
        }
        if ($profile->expectations) {
            $sections[] = ['title' => 'توقعات الحياة الزوجية', 'items' => [['label' => 'التوقعات', 'value' => $profile->expectations]]];
        }

        $prefs = $profile->partner_prefs ?? [];
        $prefItems = [];
        foreach (ProfileOptions::prefGroups() as $group) {
            foreach ($group['fields'] as $field) {
                if (! empty($field['only']) && $field['only'] !== $profile->gender) {
                    continue;
                }
                $value = $prefs[$field['key']] ?? null;
                if ($value === null || $value === '' || $value === ProfileOptions::ANY) {
                    continue;
                }
                $text = (string) $value;
                if (! empty($field['unit'])) {
                    $text .= ' '.$field['unit'];
                }
                $prefItems[] = ['label' => $field['label'], 'value' => $text];
            }
        }
        if ($prefItems !== []) {
            $sections[] = ['title' => 'ما يبحث عنه في الشريك', 'items' => $prefItems];
        }

        return $sections;
    }

    private function items(array $pairs): array
    {
        $items = [];
        foreach ($pairs as $label => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $items[] = ['label' => $label, 'value' => (string) $value];
        }

        return $items;
    }
}
