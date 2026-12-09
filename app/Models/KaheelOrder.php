<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KaheelOrder extends Model
{
    protected $table = 'kaheel_orders';

    protected $fillable = [
        'number', 'bricks_user_id', 'portal_customer_id', 'username', 'customer_type', 'customer_name',
        'package_code', 'package_name_ar', 'package_name_en',
        'tier_name_ar', 'tier_name_en',
        'compound_id', 'compound_name', 'compound_meta', 'compound_snapshot',
        'city', 'customer_notes',
        'unit_id', 'unit_no', 'bedrooms_number', 'squar_meters', 'unit_snapshot',
        'price_excl', 'price_incl', 'deposit_percent', 'deposit_amount', 'addons_total', 'alternatives_amount',
        'contract_body', 'signature', 'design_components', 'design_history', 'design_signature', 'design_signed_at', 'supplier_assignments',
        'status', 'design_status', 'payment_method', 'payment_status', 'payment_note',
        'final_payment_status', 'final_payment_method', 'final_payment_note',
    ];

    protected $casts = [
        'bricks_user_id' => 'integer',
        'portal_customer_id' => 'integer',
        'bedrooms_number' => 'integer',
        'squar_meters' => 'float',
        'compound_snapshot' => 'array',
        'unit_snapshot' => 'array',
        'price_excl' => 'float',
        'price_incl' => 'float',
        'deposit_percent' => 'float',
        'deposit_amount' => 'float',
        'addons_total' => 'float',
        'alternatives_amount' => 'float',
        'design_components' => 'array',
        'design_history' => 'array',
        'design_signed_at' => 'datetime',
        'supplier_assignments' => 'array',
    ];

    public function isIndividual(): bool
    {
        return $this->customer_type === 'individual';
    }

    public function billedTotal(): float
    {
        return round((float) $this->price_incl + (float) $this->addons_total + (float) $this->alternatives_amount, 2);
    }

    public function alternativesExcl(): float
    {
        $incl = (float) $this->alternatives_amount;
        if ($incl <= 0) {
            return 0;
        }

        return round($incl / 1.15, 2);
    }

    public function billedExcl(): float
    {
        $addonsExcl = (float) $this->addons_total > 0 ? round((float) $this->addons_total / 1.15, 2) : 0;

        return round((float) $this->price_excl + $addonsExcl + $this->alternativesExcl(), 2);
    }

    public function billedVat(): float
    {
        return round($this->billedTotal() - $this->billedExcl(), 2);
    }

    public function remainingDue(): float
    {
        return max(0, $this->billedTotal() - (float) $this->deposit_amount);
    }

    public function files(): HasMany
    {
        return $this->hasMany(KaheelOrderFile::class, 'order_id');
    }

    public function recordDesignChange(string $role, string $ar, string $en): void
    {
        $history = collect($this->design_history ?? [])->values();
        $history->push([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'actor_role' => $role === 'customer' ? 'customer' : 'admin',
            'summary_ar' => $ar,
            'summary_en' => $en,
            'created_at' => kaheel_iso(now()) ?: now()->toIso8601String(),
        ]);
        $this->design_history = $history->all();
    }

    public function designChangeLog(): array
    {
        $rows = collect();

        foreach ($this->files->where('kind', 'design')->sortBy('id')->values() as $index => $file) {
            $note = trim((string) $file->note);
            $n = $index + 1;
            $rows->push([
                'id' => 'file-'.$file->id,
                'actor_role' => 'admin',
                'summary_ar' => $note !== '' ? "رُفعت نسخة التصميم {$n}: {$note}" : "رُفعت نسخة التصميم {$n}",
                'summary_en' => $note !== '' ? "Design version {$n} uploaded: {$note}" : "Design version {$n} uploaded",
                'created_at' => kaheel_iso($file->created_at),
                'sort' => optional($file->created_at)->timestamp ?? $file->id,
            ]);
        }

        foreach ($this->events as $event) {
            $note = trim((string) $event->note);
            if ($note === '') {
                continue;
            }
            if (!str_contains($note, 'تصميم') && !str_contains(strtolower($note), 'design')) {
                continue;
            }
            $customer = str_contains($note, 'العميل') || str_contains(strtolower((string) $event->actor_name), 'customer');
            $rows->push([
                'id' => 'event-'.$event->id,
                'actor_role' => $customer ? 'customer' : 'admin',
                'summary_ar' => $note,
                'summary_en' => $note,
                'created_at' => kaheel_iso($event->created_at),
                'sort' => optional($event->created_at)->timestamp ?? $event->id,
            ]);
        }

        foreach (collect($this->design_history ?? []) as $row) {
            if (!is_array($row) || (($row['summary_ar'] ?? '') === '' && ($row['summary_en'] ?? '') === '')) {
                continue;
            }
            $rows->push([
                'id' => $row['id'] ?? uniqid('hist-'),
                'actor_role' => ($row['actor_role'] ?? '') === 'customer' ? 'customer' : 'admin',
                'summary_ar' => $row['summary_ar'] ?? $row['summary_en'] ?? '',
                'summary_en' => $row['summary_en'] ?? $row['summary_ar'] ?? '',
                'created_at' => $row['created_at'] ?? null,
                'sort' => strtotime((string) ($row['created_at'] ?? '')) ?: 0,
            ]);
        }

        return $rows
            ->sortBy('sort')
            ->unique(fn ($row) => ($row['summary_ar'] ?: $row['summary_en']).'|'.substr((string) ($row['created_at'] ?? ''), 0, 16))
            ->values()
            ->map(fn ($row) => collect($row)->except('sort')->all())
            ->all();
    }

    public static function designVersionBatches($files)
    {
        $sorted = collect($files)->sortBy('id')->values();
        $batches = [];
        foreach ($sorted as $file) {
            $last = $batches[count($batches) - 1] ?? null;
            $same = $last
                && $last['at']
                && $file->created_at
                && abs($file->created_at->diffInSeconds($last['at'])) <= 15;
            if ($same) {
                $batches[count($batches) - 1]['files']->push($file);
            } else {
                $batches[] = [
                    'at' => $file->created_at,
                    'files' => collect([$file]),
                ];
            }
        }

        $total = count($batches);

        return collect($batches)->values()->map(function ($batch, $index) use ($total) {
            $files = $batch['files'];
            $noted = $files->first(fn ($file) => filled($file->note));

            return [
                'version' => $index + 1,
                'is_current' => ($index + 1) === $total,
                'at' => $batch['at'],
                'files' => $files,
                'note' => $noted?->note ?: '',
            ];
        });
    }

    public static function groupDesignVersions($files): array
    {
        $batches = self::designVersionBatches($files);
        if ($batches->isEmpty()) {
            return ['current' => collect(), 'previous' => collect()];
        }

        return [
            'current' => $batches->last()['files'],
            'previous' => $batches->slice(0, -1)->reverse()->flatMap(fn ($batch) => $batch['files'])->values(),
        ];
    }

    public function events(): HasMany
    {
        return $this->hasMany(KaheelOrderEvent::class, 'order_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(KaheelOrderMessage::class, 'order_id');
    }

    public static function workflow(): array
    {
        return [
            'admin_review',
            'design_preparation',
            'design_review',
            'final_payment',
            'final_approval',
            'in_supply',
            'supplied',
            'closed',
        ];
    }

    public function progressStep(): int
    {
        if (in_array($this->status, ['quote_pending', 'quote_ready'], true)) {
            return 0;
        }
        if (in_array($this->payment_status, ['pending', 'rejected', null, ''], true)) {
            return 0;
        }

        $status = $this->listedStatus();
        $index = array_search($status, self::workflow(), true);

        return $index === false ? 0 : $index + 1;
    }

    public function progressPercent(): int
    {
        return [0, 13, 25, 38, 50, 63, 75, 88, 100][$this->progressStep()] ?? 0;
    }

    public function statusCopy(): array
    {
        if ($this->status === 'quote_pending') {
            return ['ar' => 'بانتظار إسناد الباقة', 'en' => 'Awaiting package assignment'];
        }
        if ($this->status === 'quote_ready') {
            return ['ar' => 'الباقة جاهزة — وقّع العقد', 'en' => 'Quote ready — sign the contract'];
        }
        if ($this->payment_status === 'pending') {
            return ['ar' => 'بانتظار تأكيد الدفع', 'en' => 'Payment under review'];
        }
        if ($this->payment_status === 'rejected') {
            return ['ar' => 'الدفع مرفوض', 'en' => 'Payment rejected'];
        }

        if ($this->status === 'final_payment') {
            if ($this->final_payment_status === 'pending') {
                return ['ar' => 'بانتظار تأكيد السداد النهائي', 'en' => 'Final payment under review'];
            }
            if ($this->final_payment_status === 'rejected') {
                return ['ar' => 'السداد النهائي مرفوض', 'en' => 'Final payment rejected'];
            }
        }

        $step = $this->progressStep();
        if ($step === 0) {
            return ['ar' => 'بانتظار العربون', 'en' => 'Awaiting deposit'];
        }

        return self::stageCopy()[$step - 1];
    }

    public function listedStatus(): string
    {
        if ($this->status === 'awaiting_approval') {
            return 'admin_review';
        }
        if ($this->status === 'final_payment' && $this->final_payment_status === 'approved') {
            return 'final_approval';
        }

        return (string) $this->status;
    }

    public function promoteApprovedFinalPayment(): void
    {
        if ($this->status !== 'final_payment' || $this->final_payment_status !== 'approved') {
            return;
        }

        $from = $this->status;
        $this->status = 'final_approval';
        $this->save();
        $this->events()->create([
            'order_id' => $this->id,
            'from_status' => $from,
            'to_status' => $this->status,
            'note' => 'تم تأكيد السداد النهائي',
            'actor_name' => optional($this->events()->latest('id')->first())->actor_name ?: 'admin',
        ]);
    }

    public function nextStatus(): ?string
    {
        $index = array_search($this->listedStatus(), self::workflow(), true);
        if ($index === false) {
            return null;
        }

        return self::workflow()[$index + 1] ?? null;
    }

    public static function contractText(string $packageName, string $unitNo, float $total, float $deposit, string $days, string $lang): string
    {
        $totalText = number_format($total, 2, '.', ',');
        $depositText = number_format($deposit, 2, '.', ',');
        if ($lang === 'en') {
            return implode("\n", [
                'Furnishing services agreement — FORMA BY AZURE',
                "1. Scope: supply, delivery and installation of the {$packageName} furnishing package for unit {$unitNo}.",
                "2. Value: {$totalText} SAR including VAT. A deposit of {$depositText} SAR is payable on signature.",
                '3. Design: the company prepares the design after reviewing the unit plan submitted by the client.',
                '4. Modifications: any change or upgrade selected by the client is priced separately and added to the final invoice.',
                '5. Final payment: the remaining balance and all add-ons are paid before production begins.',
                "6. Delivery: {$days} working days from final payment, excluding Friday and Saturday.",
                '7. Handover: handover takes place at the unit and is recorded with a signed handover report.',
                '8. This agreement is stored with the order and cannot be modified after signature.',
            ]);
        }

        return implode("\n", [
            'عقد تقديم خدمات تأثيث — FORMA BY AZURE',
            "١. نطاق العمل: توريد وتركيب وتسليم باقة التأثيث {$packageName} للوحدة {$unitNo}.",
            "٢. القيمة: {$totalText} ريال شاملة ضريبة القيمة المضافة، ويُسدَّد عربون قدره {$depositText} ريال عند التوقيع.",
            '٣. التصميم: تقوم الشركة بإعداد التصميم بعد مراجعة مخطط الوحدة المرفوع من العميل.',
            '٤. التعديلات: أي تغيير أو بديل يختاره العميل يُسعَّر بشكل منفصل ويُضاف إلى الفاتورة النهائية.',
            '٥. السداد النهائي: يُسدَّد المتبقي مع قيمة التعديلات قبل بدء التنفيذ والتوريد.',
            "٦. مدة التسليم: {$days} يوم عمل من تاريخ السداد النهائي، عدا الجمعة والسبت.",
            '٧. الاستلام: يتم الاستلام في الوحدة ويُوثَّق بمحضر استلام موقّع يُرفق بالطلب.',
            '٨. يُحفظ هذا العقد ضمن مستندات الطلب ولا يمكن تعديله بعد التوقيع.',
        ]);
    }

    public static function stageCopy(): array
    {
        return [
            ['ar' => 'قيد مراجعة الإدارة', 'en' => 'Under review'],
            ['ar' => 'قيد إعداد التصميم', 'en' => 'Design in preparation'],
            ['ar' => 'بانتظار مراجعة العميل', 'en' => 'Awaiting your review'],
            ['ar' => 'بانتظار السداد النهائي', 'en' => 'Awaiting final payment'],
            ['ar' => 'الموافقة النهائية', 'en' => 'Final approval'],
            ['ar' => 'قيد التنفيذ والتوريد', 'en' => 'In production'],
            ['ar' => 'تم التوريد', 'en' => 'Supplied'],
            ['ar' => 'مغلق', 'en' => 'Closed'],
        ];
    }
}
