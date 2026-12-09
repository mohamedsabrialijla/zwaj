<?php

namespace App\Support\Zwaj;

use App\Models\Profile;

class Compatibility
{
    public function score(Profile $viewer, Profile $candidate): ?int
    {
        $mine = $this->fit($viewer->partner_prefs ?? [], $candidate, $viewer);
        $theirs = $this->fit($candidate->partner_prefs ?? [], $viewer, $candidate);
        $parts = array_values(array_filter([$mine, $theirs], fn ($value) => $value !== null));

        if ($parts === []) {
            return null;
        }

        return (int) round(array_sum($parts) / count($parts));
    }

    public function label(?int $score): string
    {
        if ($score === null) {
            return 'غير محدد';
        }

        return match (true) {
            $score >= 90 => 'توافق ممتاز',
            $score >= 75 => 'توافق عالٍ',
            $score >= 50 => 'توافق متوسط',
            default => 'توافق منخفض',
        };
    }

    private function fit(array $prefs, Profile $candidate, Profile $seeker): ?int
    {
        $checks = [];
        $details = $candidate->details ?? [];
        $want = fn (string $key): mixed => $prefs[$key] ?? null;
        $set = function (mixed $value) use (&$checks): void {
            if ($value === null) {
                return;
            }
            $checks[] = (bool) $value;
        };
        $specified = fn (mixed $value): bool => $value !== null && $value !== '' && $value !== ProfileOptions::ANY;

        if ($specified($want('age_min')) || $specified($want('age_max'))) {
            $age = $candidate->age();
            $ok = true;
            if ($specified($want('age_min'))) {
                $ok = $ok && $age >= (int) $want('age_min');
            }
            if ($specified($want('age_max'))) {
                $ok = $ok && $age <= (int) $want('age_max');
            }
            $set($ok);
        }

        if ($specified($want('height_min')) || $specified($want('height_max'))) {
            $height = isset($details['height']) ? (int) $details['height'] : null;
            $ok = $height !== null;
            if ($ok && $specified($want('height_min'))) {
                $ok = $height >= (int) $want('height_min');
            }
            if ($ok && $specified($want('height_max'))) {
                $ok = $height <= (int) $want('height_max');
            }
            $set($ok);
        }

        foreach (['tribal', 'nationality', 'region', 'build', 'skin', 'prayer', 'hijab', 'beard', 'sector'] as $key) {
            if ($specified($want($key))) {
                $set(($details[$key] ?? null) === $want($key));
            }
        }

        if ($specified($want('city'))) {
            $set(trim((string) $candidate->city) === trim((string) $want('city')));
        }

        if ($specified($want('religiosity'))) {
            $set($candidate->religiosity === $want('religiosity'));
        }

        if ($specified($want('smoking'))) {
            $set(($details['smoking'] ?? null) === 'لا');
        }

        if ($specified($want('education'))) {
            $set($this->educationRank($candidate->education) >= $this->educationRank((string) $want('education')));
        }

        if ($specified($want('marital_status'))) {
            $set($this->sameMarital((string) $want('marital_status'), $candidate->marital_status));
        }

        if ($specified($want('children')) && $want('children') !== 'أقبل بوجود أبناء') {
            $children = (int) ($details['children'] ?? 0);
            $set($want('children') === 'بدون أبناء' ? $children === 0 : true);
        }

        if ($specified($want('health'))) {
            $health = $details['health'] ?? null;
            $set(match ($want('health')) {
                'سليم/ة فقط' => $health === 'سليم/ة',
                'أقبل الحالات المستقرة' => in_array($health, ['سليم/ة', 'مرض مزمن مستقر'], true),
                default => true,
            });
        }

        if ($specified($want('accept_polygamy')) && $want('accept_polygamy') === 'لا أقبل') {
            $set(($details['polygamy'] ?? null) !== 'أرغب بزوجة ثانية' && $candidate->marital_status !== 'متزوج');
        }

        if ($specified($want('work_after'))) {
            $works = in_array($details['work_after'] ?? null, ['أرغب بالعمل', 'حسب الاتفاق'], true)
                || ($details['employment_status'] ?? null) === 'تعمل';
            $set($want('work_after') === 'أوافق' ? $works : ! $works);
        }

        if ($specified($want('income')) && ($details['income'] ?? null) !== 'أفضل عدم الذكر') {
            $set($this->incomeMeets((string) ($details['income'] ?? ''), (string) $want('income')));
        }

        if ($specified($want('relocate'))) {
            $set(($details['relocate'] ?? null) === $want('relocate'));
        }

        if ($specified($want('residence_scope'))) {
            $set(match ($want('residence_scope')) {
                'مدينتي الحالية فقط' => $candidate->city === $seeker->city,
                'مدن محددة' => $this->cityAllowed($candidate->city, (string) ($prefs['residence_cities'] ?? '')),
                default => true,
            });
        }

        if ($checks === []) {
            return null;
        }

        return (int) round(100 * (count(array_filter($checks)) / count($checks)));
    }

    private function educationRank(?string $value): int
    {
        $rank = array_search($value, ProfileOptions::EDUCATION, true);

        return $rank === false ? 0 : $rank + 1;
    }

    private function sameMarital(string $pref, ?string $actual): bool
    {
        $groups = [
            ['أعزب/عزباء', 'لم يسبق له/لها الزواج', 'أعزب', 'بكر / لم يسبق لها الزواج'],
            ['مطلق/مطلقة', 'مطلق/ة', 'مطلقة', 'مطلق'],
            ['أرمل/أرملة', 'أرمل/ة', 'أرملة', 'أرمل'],
            ['متزوج', 'متزوجة'],
        ];

        foreach ($groups as $group) {
            if (in_array($pref, $group, true) && in_array($actual, $group, true)) {
                return true;
            }
        }

        return $pref === $actual;
    }

    private function incomeMeets(string $actual, string $minimum): bool
    {
        $rank = [
            'أقل من 8,000' => 1,
            '8,000 - 15,000' => 2,
            '15,000 - 25,000' => 3,
            'أكثر من 25,000' => 4,
        ];
        $need = match ($minimum) {
            '8,000 فأكثر' => 2,
            '15,000 فأكثر' => 3,
            '25,000 فأكثر' => 4,
            default => 0,
        };

        return ($rank[$actual] ?? 0) >= $need;
    }

    private function cityAllowed(string $city, string $list): bool
    {
        $cities = preg_split('/\s*[،,]\s*/u', $list, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return in_array($city, $cities, true);
    }
}
