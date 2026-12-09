<?php

namespace App\Http\Controllers\Zwaj;

use App\Models\Profile;
use App\Models\ProfileLike;
use App\Models\ProfileReport;
use App\Models\MarriageRequest;
use App\Models\UserNotification;
use App\Support\Zwaj\Compatibility;
use App\Support\Zwaj\ProfileOptions;
use App\Support\Zwaj\ProfilePresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PartnerController extends ZwajController
{
    public function index(Request $request, Compatibility $compatibility, ProfilePresenter $presenter): JsonResponse
    {
        $user = $request->user();
        $gender = $user->oppositeGender();
        if (! $gender) {
            return $this->fail('عرض الشركاء متاح لحساب الرجل والمرأة', 403);
        }

        $filters = $this->filters($request);
        if ($filters instanceof JsonResponse) {
            return $filters;
        }

        $query = Profile::query()
            ->where('published', true)
            ->where('gender', $gender)
            ->where('owner_id', '!=', $user->id);

        if ($filters['city']) {
            $query->where('city', $filters['city']);
        }
        if ($filters['marital_status']) {
            $query->where('marital_status', $filters['marital_status']);
        }
        if ($filters['education']) {
            $query->where('education', $filters['education']);
        }
        if ($filters['religiosity']) {
            $query->where('religiosity', $filters['religiosity']);
        }
        if ($filters['tribal']) {
            $query->where('details->tribal', $filters['tribal']);
        }
        if ($filters['nationality']) {
            $query->where('details->nationality', $filters['nationality']);
        }
        if ($filters['non_smoker']) {
            $query->where('details->smoking', 'لا');
        }
        if ($filters['min_age']) {
            $query->where('birth_year', '<=', now()->year - $filters['min_age']);
        }
        if ($filters['max_age']) {
            $query->where('birth_year', '>=', now()->year - $filters['max_age']);
        }
        if ($filters['min_height']) {
            $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(details, "$.height")) AS UNSIGNED) >= ?', [$filters['min_height']]);
        }
        if ($filters['max_height']) {
            $query->whereRaw('CAST(JSON_UNQUOTE(JSON_EXTRACT(details, "$.height")) AS UNSIGNED) <= ?', [$filters['max_height']]);
        }
        if ($filters['q'] !== '') {
            $term = '%'.$filters['q'].'%';
            $query->where(function ($builder) use ($term) {
                $builder->where('display_name', 'like', $term)
                    ->orWhere('occupation', 'like', $term)
                    ->orWhere('city', 'like', $term);
            });
        }

        $profiles = $query->limit(300)->get();
        $viewerProfile = $user->profile;
        $liked = ProfileLike::where('user_id', $user->id)->whereIn('profile_id', $profiles->pluck('id'))->pluck('profile_id')->all();
        $activeTarget = MarriageRequest::where('requester_id', $user->id)
            ->whereIn('status', MarriageRequest::BLOCKING)
            ->value('target_profile_id');

        $rows = $profiles->map(function (Profile $profile) use ($compatibility, $presenter, $viewerProfile, $liked, $activeTarget) {
            $score = $viewerProfile ? $compatibility->score($viewerProfile, $profile) : null;

            return [
                'score' => $score,
                'created_at' => $profile->created_at,
                'birth_year' => $profile->birth_year,
                'card' => $presenter->card($profile, $score, in_array($profile->id, $liked, true), (int) $activeTarget === (int) $profile->id),
            ];
        });

        $rows = match ($filters['sort']) {
            'youngest' => $rows->sortByDesc('birth_year'),
            'newest' => $rows->sortByDesc('created_at'),
            default => $rows->sortByDesc(fn ($row) => $row['score'] ?? -1),
        };

        $page = max(1, (int) $request->input('page', 1));
        $perPage = 12;
        $total = $rows->count();
        $items = $rows->slice(($page - 1) * $perPage, $perPage)->pluck('card')->values();

        return $this->ok('قائمة الشركاء', [
            'partners' => $items,
            'can_send_request' => $viewerProfile !== null && $activeTarget === null,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => max(1, (int) ceil($total / $perPage)),
            ],
        ]);
    }

    public function show(Request $request, Profile $profile, ProfilePresenter $presenter): JsonResponse
    {
        $denied = $this->visiblePartner($request, $profile);
        if ($denied) {
            return $denied;
        }

        $liked = ProfileLike::where('user_id', $request->user()->id)->where('profile_id', $profile->id)->exists();
        $activeTarget = MarriageRequest::where('requester_id', $request->user()->id)
            ->whereIn('status', MarriageRequest::BLOCKING)
            ->value('target_profile_id');

        $viewer = $request->user()->profile;
        if (! $viewer) {
            return $this->ok('تفاصيل الشريك', array_merge(
                $presenter->card($profile, null, $liked, false),
                [
                    'bio' => $profile->bio,
                    'expectations' => $profile->expectations,
                    'details' => $profile->details ?? [],
                    'partner_prefs' => $profile->partner_prefs ?? [],
                    'sections' => $presenter->sections($profile),
                ]
            ));
        }

        return $this->ok('تفاصيل الشريك', $presenter->detail(
            $profile,
            $viewer,
            $liked,
            (int) $activeTarget === (int) $profile->id
        ));
    }

    public function like(Request $request, Profile $profile): JsonResponse
    {
        $denied = $this->visiblePartner($request, $profile);
        if ($denied) {
            return $denied;
        }

        $user = $request->user();
        if (! $user->profile) {
            return $this->fail('يرجى إنشاء ملفك أولاً', 422);
        }

        $existing = ProfileLike::where('user_id', $user->id)->where('profile_id', $profile->id)->first();
        if ($existing) {
            $existing->delete();

            return $this->ok('تم إلغاء الإعجاب', ['liked' => false, 'profile_id' => $profile->id]);
        }

        ProfileLike::create([
            'user_id' => $user->id,
            'profile_id' => $profile->id,
        ]);

        UserNotification::create([
            'user_id' => $profile->owner_id,
            'title' => 'إعجاب جديد',
            'body' => 'أعجب '.$user->profile->display_name.' بملفك.',
        ]);

        return $this->ok('تم تسجيل إعجابك', ['liked' => true, 'profile_id' => $profile->id]);
    }

    public function report(Request $request, Profile $profile): JsonResponse
    {
        $denied = $this->visiblePartner($request, $profile);
        if ($denied) {
            return $denied;
        }

        $data = $this->validated($request, [
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ], [], ['reason' => 'سبب البلاغ']);

        $open = ProfileReport::where('reporter_id', $request->user()->id)
            ->where('profile_id', $profile->id)
            ->where('status', 'open')
            ->exists();

        if ($open) {
            return $this->fail('لديك بلاغ قائم على هذا الملف', 409);
        }

        $report = ProfileReport::create([
            'reporter_id' => $request->user()->id,
            'profile_id' => $profile->id,
            'reason' => $data['reason'],
            'status' => 'open',
        ]);

        UserNotification::create([
            'user_id' => $request->user()->id,
            'title' => 'تم استلام البلاغ',
            'body' => 'سيُراجع البلاغ من فريق الثقة والسلامة.',
        ]);

        return $this->ok('تم استلام البلاغ وسيُراجع من فريق الثقة والسلامة', [
            'id' => $report->id,
            'profile_id' => $profile->id,
            'status' => 'open',
        ], 201);
    }

    private function visiblePartner(Request $request, Profile $profile): ?JsonResponse
    {
        $user = $request->user();
        if (! $profile->published || $profile->owner_id === $user->id || $profile->gender !== $user->oppositeGender()) {
            return $this->fail('هذا الملف غير متاح', 404);
        }

        return null;
    }

    private function filters(Request $request): array|JsonResponse
    {
        $city = trim((string) $request->input('city', ''));
        $marital = trim((string) $request->input('marital_status', ''));
        $education = trim((string) $request->input('education', ''));
        $religiosity = trim((string) $request->input('religiosity', ''));
        $tribal = trim((string) $request->input('tribal', ''));
        $nationality = trim((string) $request->input('nationality', ''));
        $sort = trim((string) $request->input('sort', 'match'));

        if ($city !== '' && ! in_array($city, ProfileOptions::CITIES, true)) {
            return $this->fail('المدينة غير معروفة');
        }
        if ($marital !== '' && ! in_array($marital, ProfileOptions::MARITAL, true)) {
            return $this->fail('الحالة الاجتماعية غير صالحة');
        }
        if ($education !== '' && ! in_array($education, ProfileOptions::EDUCATION, true)) {
            return $this->fail('المؤهل غير صالح');
        }
        if ($religiosity !== '' && ! in_array($religiosity, ProfileOptions::RELIGIOSITY, true)) {
            return $this->fail('مستوى التدين غير صالح');
        }
        if ($tribal !== '' && ! in_array($tribal, ['قبلي', 'غير قبلي'], true)) {
            return $this->fail('النسب غير صالح');
        }
        if ($nationality !== '' && ! in_array($nationality, ['سعودي/ة', 'سعودي/ة من أم غير سعودية', 'مقيم/ة'], true)) {
            return $this->fail('الجنسية غير صالحة');
        }
        if ($sort === 'eval') {
            $sort = 'match';
        }
        if (! in_array($sort, ['match', 'newest', 'youngest'], true)) {
            return $this->fail('ترتيب النتائج غير صالح');
        }

        return [
            'q' => trim((string) $request->input('q', '')),
            'city' => $city,
            'marital_status' => $marital,
            'education' => $education,
            'religiosity' => $religiosity,
            'tribal' => $tribal,
            'nationality' => $nationality,
            'non_smoker' => $request->boolean('non_smoker') || $request->input('smoking') === 'لا',
            'min_age' => $request->filled('min_age') ? (int) $request->input('min_age') : null,
            'max_age' => $request->filled('max_age') ? (int) $request->input('max_age') : null,
            'min_height' => $request->filled('min_height') ? (int) $request->input('min_height') : null,
            'max_height' => $request->filled('max_height') ? (int) $request->input('max_height') : null,
            'sort' => $sort,
        ];
    }
}
