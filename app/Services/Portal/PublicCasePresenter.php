<?php

namespace App\Services\Portal;

use App\Enums\CaseCategory;
use App\Enums\ChargeStage;
use App\Models\CaseStage;
use App\Models\Charge;
use App\Models\CourtCase;
use App\Models\Hearing;

/**
 * Anonymized public view of a verified case: no names, no case numbers, no judges or
 * prosecutors, and dates reduced to month and year.
 *
 * Like the rest of the portal it describes the case, not the findings of the monitoring: no
 * judgment outcomes and no postponed, late or closed hearings (staff panel and researchers only).
 *
 * A criminal case is described by its offences ("vepra"); a civil, commercial or administrative one by its lawsuit
 * ("padia"): the type of dispute, or the administrative body sued.
 */
final class PublicCasePresenter
{
    /**
     * Relations needed by summary()/detail().
     *
     * @return array<int|string, mixed>
     */
    public static function relations(): array
    {
        return [
            'court', 'department', 'stages',
            'charges.offence.criminalCode',
            'civilDetails.disputeType',
            'administrativeDetails.institution',
            'hearings' => fn ($query) => $query->verified(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function summary(CourtCase $case): array
    {
        /** @var CaseStage|null $latest */
        $latest = $case->stages->sortBy(fn (CaseStage $stage): int => $stage->stage->order())->last();
        $first = $case->stages->whereNotNull('date')->sortBy('date')->first();

        return [
            'ref' => $case->public_code,
            'public_ref' => $case->public_ref,
            'type' => $case->type->getLabel(),
            'court' => $case->court?->label(),
            'department' => $case->department?->label(),
            'year' => (int) ($first?->date?->format('Y') ?? $case->created_at?->format('Y')),
            'criminal' => $case->type->isCriminal(),
            'offences' => $case->type->isCriminal() ? self::offences($case) : [],
            'claims' => self::claims($case),
            'stage' => $latest?->stage->getLabel(),
            'hearings' => $case->hearings->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(CourtCase $case): array
    {
        return [
            ...self::summary($case),
            'timeline' => $case->stages
                ->sortBy(fn (CaseStage $stage): int => $stage->stage->order())
                ->map(fn (CaseStage $stage): array => [
                    'stage' => $stage->stage->getLabel(),
                    'date' => $stage->date?->format('m.Y'),
                ])
                ->values()
                ->all(),
            'hearing_summary' => [
                'total' => $case->hearings->count(),
                'first' => $case->hearings->min(fn (Hearing $hearing) => $hearing->hearing_date)?->format('m.Y'),
                'last' => $case->hearings->max(fn (Hearing $hearing) => $hearing->hearing_date)?->format('m.Y'),
            ],
        ];
    }

    /**
     * What the lawsuit of a civil, commercial or administrative case is about: the type of dispute, or the
     * administrative body sued (a public body, never a person). Empty for a criminal case.
     *
     * @return list<string>
     */
    public static function claims(CourtCase $case): array
    {
        $claim = match ($case->type->category()) {
            CaseCategory::Criminal => null,
            CaseCategory::Administrative => ($institution = $case->administrativeDetails?->institution)
                ? __('portal.cases.respondent_body', ['name' => $institution->label()])
                : null,
            CaseCategory::Civil, CaseCategory::Commercial => ($type = $case->civilDetails?->disputeType)
                ? __('portal.cases.dispute_type', ['type' => $type->label()])
                : null,
        };

        return $claim === null ? [] : [$claim];
    }

    /**
     * Offence titles (most advanced charge stage first), without parties.
     *
     * @return list<string>
     */
    public static function offences(CourtCase $case): array
    {
        $order = [ChargeStage::Judgment->value => 0, ChargeStage::Indictment->value => 1, ChargeStage::CriminalReport->value => 2];

        return $case->charges
            ->sortBy(fn (Charge $charge): int => $order[$charge->stage->value] ?? 3)
            ->map(fn (Charge $charge): string => $charge->offence->label())
            ->unique()
            ->values()
            ->all();
    }
}
