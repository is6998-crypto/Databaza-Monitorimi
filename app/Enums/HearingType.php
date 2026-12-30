<?php

namespace App\Enums;

use App\Enums\Concerns\HasCategoryOptions;
use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum HearingType: string implements HasLabel
{
    use HasCategoryOptions;
    use HasTranslatedLabel;

    case Initial = 'initial';
    case Second = 'second';
    case MainTrial = 'main_trial';
    case ClosingArguments = 'closing_arguments';
    case JudgmentAnnouncement = 'judgment_announcement';
    case AppealSession = 'appeal_session';
    case Preparatory = 'preparatory';
    case Other = 'other';
    case MainHearing = 'main_hearing';
    case DecisionAnnouncement = 'decision_announcement';
    case SecondInstance = 'second_instance';
    case FirstReview = 'first_review';
    case FurtherReview = 'further_review';

    public function isRetired(): bool
    {
        return $this === self::Second;
    }

    /**
     * The answers offered for a kind of case. The second hearing (`second`) is retired: no longer offered, but hearings
     * that had one keep it, and it still shows on them and in filters.
     */
    public static function forCategory(CaseCategory $category): array
    {
        return match ($category) {
            CaseCategory::Criminal => [self::Initial, self::MainTrial, self::ClosingArguments, self::JudgmentAnnouncement, self::AppealSession, self::Preparatory, self::Other],
            CaseCategory::Civil, CaseCategory::Commercial => [self::Preparatory, self::MainHearing, self::DecisionAnnouncement, self::SecondInstance, self::Other],
            CaseCategory::Administrative => [self::FirstReview, self::FurtherReview, self::JudgmentAnnouncement, self::Other],
        };
    }
}
