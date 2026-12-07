<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The kind of a first-instance decision (several per decision): a civil judgment on admission or for absence,
 * an administrative judgment on the merits or for reinstatement…
 */
enum DecisionKind: string implements HasLabel
{
    use HasTranslatedLabel;

    case Partial = 'partial';
    case OnAdmission = 'on_admission';
    case Waiver = 'waiver';
    case FailureToRespond = 'failure_to_respond';
    case Absence = 'absence';
    case WithoutMainHearing = 'without_main_hearing';
    case OnMerits = 'on_merits';
    case Damages = 'damages';
    case Reinstatement = 'reinstatement';
    case Enforcement = 'enforcement';
    case Other = 'other';

    /**
     * @return list<self>
     */
    public static function forStage(?StageType $stage): array
    {
        return match ($stage) {
            StageType::CivilDecisionAnnounced => [self::Partial, self::OnAdmission, self::Waiver, self::FailureToRespond, self::Absence, self::WithoutMainHearing, self::Other],
            StageType::AdminJudgmentAnnounced => [self::OnMerits, self::Damages, self::Reinstatement, self::Enforcement, self::Other],
            default => [],
        };
    }
}
