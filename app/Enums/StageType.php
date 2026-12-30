<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Case milestones. Each case has at most one row per stage type (except hearings,
 * which have their own table). Dates must respect the order defined in predecessors().
 *
 * The legal time limits between milestones are in App\Enums\DeadlineRule: the end of the main trial, the
 * day the Court of Appeals received the file, the day a civil appeal was sent to the second instance and the day
 * the parties received the second-instance decision exist as milestones because limits are counted from them.
 */
enum StageType: string implements HasLabel
{
    use HasTranslatedLabel;

    case CriminalReportFiled = 'criminal_report_filed';
    case InvestigationOpened = 'investigation_opened';
    case InvestigationSuspended = 'investigation_suspended';
    case InvestigationClosed = 'investigation_closed';
    case IndictmentDrafted = 'indictment_drafted';
    case IndictmentFiled = 'indictment_filed';
    case InitialHearing = 'initial_hearing';
    case SecondHearing = 'second_hearing';
    case IndictmentDecision = 'indictment_decision';
    case PleaAgreement = 'plea_agreement';
    case MainHearing = 'main_hearing';
    case MainHearingConcluded = 'main_hearing_concluded';
    case JudgmentAnnounced = 'judgment_announced';
    case JudgmentDrafted = 'judgment_drafted';
    case AppealFiled = 'appeal_filed';
    case AppealFilesReceived = 'appeal_files_received';
    case AppealDecision = 'appeal_decision';
    case ProtectionOfLegalityRequested = 'protection_of_legality_requested';
    case SupremeCourtDecision = 'supreme_court_decision';
    case JudgmentExecuted = 'judgment_executed';

    // Civil and commercial cases (Law 03/L-006 on Contested Procedure).
    case CivilLawsuitFiled = 'civil_lawsuit_filed';
    case CivilPreparatoryHearing = 'civil_preparatory_hearing';
    case CivilMainHearing = 'civil_main_hearing';
    case CivilDecisionAnnounced = 'civil_decision_announced';
    case CivilJudgmentDrafted = 'civil_judgment_drafted';
    case CivilJudgmentSent = 'civil_judgment_sent';
    case CivilAppealFiled = 'civil_appeal_filed';
    // The first-instance court sends the appeal and the file to the second instance (a time limit is counted to it).
    case CivilAppealForwarded = 'civil_appeal_forwarded';
    case CivilAppealDecision = 'civil_appeal_decision';
    // The parties receive the second-instance decision (the time limits for revision and protection of legality run from it).
    case CivilAppealDecisionDelivered = 'civil_appeal_decision_delivered';
    case CivilRevisionFiled = 'civil_revision_filed';
    case CivilRevisionDecision = 'civil_revision_decision';
    case CivilProtectionRequested = 'civil_protection_requested';
    case CivilProtectionDecision = 'civil_protection_decision';
    case CivilJudgmentEnforced = 'civil_judgment_enforced';

    // Administrative cases (Law 08/L-182 on Administrative Conflicts); the procedure before the administration is
    // on the case form.
    case AdminLawsuitFiled = 'admin_lawsuit_filed';
    case AdminLawsuitAdmitted = 'admin_lawsuit_admitted';
    case AdminJudgmentAnnounced = 'admin_judgment_announced';
    case AdminJudgmentDrafted = 'admin_judgment_drafted';
    case AdminJudgmentReceived = 'admin_judgment_received';
    case AdminAppealFiled = 'admin_appeal_filed';
    case AdminAppealDecision = 'admin_appeal_decision';
    case AdminExtraordinaryRemedy = 'admin_extraordinary_remedy';
    case AdminSupremeDecision = 'admin_supreme_decision';
    case AdminJudgmentExecuted = 'admin_judgment_executed';

    /**
     * The kind of case the stage belongs to; commercial cases follow the civil procedure.
     */
    public function category(): CaseCategory
    {
        return match (true) {
            str_starts_with($this->value, 'civil_') => CaseCategory::Civil,
            str_starts_with($this->value, 'admin_') => CaseCategory::Administrative,
            default => CaseCategory::Criminal,
        };
    }

    public function isFor(?CaseCategory $category): bool
    {
        return $category === null || $this->category() === ($category === CaseCategory::Commercial ? CaseCategory::Civil : $category);
    }

    /**
     * @return list<self>
     */
    public static function forCategory(?CaseCategory $category): array
    {
        return array_values(array_filter(self::cases(), fn (self $stage): bool => $stage->isFor($category)));
    }

    /**
     * The stages offered when a stage is added: those of the case's kind, without the retired ones.
     *
     * @return array<string, string>
     */
    public static function optionsFor(?CaseCategory $category): array
    {
        $options = [];

        foreach (self::forCategory($category) as $stage) {
            if (! $stage->isRetired()) {
                $options[$stage->value] = $stage->getLabel();
            }
        }

        return $options;
    }

    /**
     * No longer offered for new entries (the monitoring team retired the second hearing). Cases that had one keep it,
     * and it still shows on them.
     */
    public function isRetired(): bool
    {
        return $this === self::SecondHearing;
    }

    /**
     * Stages that must be dated on or before this one when both exist.
     *
     * @return list<self>
     */
    public function predecessors(): array
    {
        return match ($this) {
            self::CriminalReportFiled => [],
            self::InvestigationOpened => [self::CriminalReportFiled],
            self::InvestigationSuspended => [self::InvestigationOpened],
            self::InvestigationClosed => [self::InvestigationOpened],
            self::IndictmentDrafted => [self::CriminalReportFiled, self::InvestigationOpened],
            self::IndictmentFiled => [self::IndictmentDrafted, self::InvestigationOpened],
            self::InitialHearing => [self::IndictmentFiled],
            self::SecondHearing => [self::InitialHearing],
            self::IndictmentDecision => [self::IndictmentFiled],
            self::PleaAgreement => [self::IndictmentFiled],
            self::MainHearing => [self::InitialHearing, self::SecondHearing],
            self::MainHearingConcluded => [self::MainHearing],
            self::JudgmentAnnounced => [self::MainHearing, self::MainHearingConcluded, self::InitialHearing],
            self::JudgmentDrafted => [self::JudgmentAnnounced],
            self::AppealFiled => [self::JudgmentAnnounced],
            self::AppealFilesReceived => [self::AppealFiled],
            self::AppealDecision => [self::AppealFiled, self::AppealFilesReceived],
            self::ProtectionOfLegalityRequested => [self::JudgmentAnnounced, self::AppealDecision],
            self::SupremeCourtDecision => [self::ProtectionOfLegalityRequested],
            self::JudgmentExecuted => [self::JudgmentAnnounced, self::AppealDecision],

            self::CivilLawsuitFiled => [],
            self::CivilPreparatoryHearing => [self::CivilLawsuitFiled],
            self::CivilMainHearing => [self::CivilLawsuitFiled, self::CivilPreparatoryHearing],
            self::CivilDecisionAnnounced => [self::CivilLawsuitFiled, self::CivilMainHearing],
            self::CivilJudgmentDrafted => [self::CivilDecisionAnnounced],
            self::CivilJudgmentSent => [self::CivilDecisionAnnounced, self::CivilJudgmentDrafted],
            self::CivilAppealFiled => [self::CivilDecisionAnnounced, self::CivilJudgmentSent],
            self::CivilAppealForwarded => [self::CivilAppealFiled],
            self::CivilAppealDecision => [self::CivilAppealFiled, self::CivilAppealForwarded],
            self::CivilAppealDecisionDelivered => [self::CivilAppealDecision],
            self::CivilRevisionFiled => [self::CivilAppealDecision, self::CivilAppealDecisionDelivered],
            self::CivilRevisionDecision => [self::CivilRevisionFiled],
            self::CivilProtectionRequested => [self::CivilDecisionAnnounced, self::CivilAppealDecision],
            self::CivilProtectionDecision => [self::CivilProtectionRequested],
            self::CivilJudgmentEnforced => [self::CivilDecisionAnnounced, self::CivilAppealDecision],

            self::AdminLawsuitFiled => [],
            self::AdminLawsuitAdmitted => [self::AdminLawsuitFiled],
            self::AdminJudgmentAnnounced => [self::AdminLawsuitFiled, self::AdminLawsuitAdmitted],
            self::AdminJudgmentDrafted => [self::AdminJudgmentAnnounced],
            self::AdminJudgmentReceived => [self::AdminJudgmentAnnounced, self::AdminJudgmentDrafted],
            self::AdminAppealFiled => [self::AdminJudgmentAnnounced, self::AdminJudgmentReceived],
            self::AdminAppealDecision => [self::AdminAppealFiled],
            self::AdminExtraordinaryRemedy => [self::AdminJudgmentAnnounced, self::AdminAppealDecision],
            self::AdminSupremeDecision => [self::AdminExtraordinaryRemedy],
            self::AdminJudgmentExecuted => [self::AdminJudgmentAnnounced, self::AdminAppealDecision],
        };
    }

    /**
     * Transitive closure of predecessors().
     *
     * @return list<self>
     */
    public function allPredecessors(): array
    {
        $seen = [];
        $stack = $this->predecessors();

        while ($stack !== []) {
            $stage = array_pop($stack);

            if (isset($seen[$stage->value])) {
                continue;
            }

            $seen[$stage->value] = $stage;
            array_push($stack, ...$stage->predecessors());
        }

        return array_values($seen);
    }

    /**
     * @return list<StageOutcome>
     */
    public function outcomes(): array
    {
        return match ($this) {
            self::IndictmentDecision => [StageOutcome::Approved, StageOutcome::Rejected, StageOutcome::Dismissed],
            self::PleaAgreement => [StageOutcome::Accepted, StageOutcome::Rejected],
            self::JudgmentAnnounced, self::JudgmentDrafted => [StageOutcome::Convicting, StageOutcome::Acquitting, StageOutcome::Rejecting, StageOutcome::Mixed],
            self::AppealDecision => [StageOutcome::Confirmed, StageOutcome::Modified, StageOutcome::Annulled, StageOutcome::ReturnedForRetrial],
            self::SupremeCourtDecision => [StageOutcome::Approved, StageOutcome::PartiallyApproved, StageOutcome::Rejected],

            self::CivilDecisionAnnounced => [StageOutcome::Approved, StageOutcome::Rejected, StageOutcome::PartiallyApproved, StageOutcome::Settled, StageOutcome::Withdrawn],
            self::AdminJudgmentAnnounced => [StageOutcome::Approved, StageOutcome::Rejected, StageOutcome::PartiallyApproved, StageOutcome::Other],
            // "Vendim për prit[shje]" on the old forms: the judgment is quashed and the case sent back for retrial.
            self::CivilAppealDecision, self::AdminAppealDecision => [StageOutcome::Rejected, StageOutcome::ApprovedAndModified, StageOutcome::Dismissed, StageOutcome::ReturnedForRetrial, StageOutcome::Other],
            self::CivilRevisionDecision => [StageOutcome::Rejected, StageOutcome::Annulled, StageOutcome::Modified, StageOutcome::Other],
            self::CivilProtectionDecision => [StageOutcome::Rejected, StageOutcome::Annulled, StageOutcome::Modified, StageOutcome::Approved, StageOutcome::Other],
            self::AdminSupremeDecision => [StageOutcome::Rejected, StageOutcome::Annulled, StageOutcome::Modified, StageOutcome::Approved, StageOutcome::Reinstated, StageOutcome::Other],
            default => [],
        };
    }

    public function hasOutcome(): bool
    {
        return $this->outcomes() !== [];
    }

    public function needsApplicant(): bool
    {
        return $this === self::CriminalReportFiled;
    }

    public function needsProsecutor(): bool
    {
        return $this === self::IndictmentDrafted;
    }

    public function canBeDirectIndictment(): bool
    {
        return $this === self::IndictmentFiled;
    }

    public function needsAppellant(): bool
    {
        return in_array($this, [self::AppealFiled, self::ProtectionOfLegalityRequested, self::CivilAppealFiled, self::CivilRevisionFiled, self::AdminAppealFiled], true);
    }

    /**
     * Civil and commercial decisions are a judgment or a ruling.
     */
    public function hasDecisionForm(): bool
    {
        return $this === self::CivilDecisionAnnounced;
    }

    /**
     * @return list<DecisionKind>
     */
    public function decisionKinds(): array
    {
        return DecisionKind::forStage($this);
    }

    public function hasRemedy(): bool
    {
        return $this === self::AdminExtraordinaryRemedy;
    }

    /**
     * Second-instance decisions record the court (or the Commercial Court's chamber) that decided.
     */
    public function recordsCourt(): bool
    {
        return in_array($this, [self::CivilAppealDecision, self::AdminAppealDecision], true);
    }

    /**
     * Position on the timeline (used for sorting).
     */
    public function order(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    /**
     * @return array<string, string>
     */
    public static function optionsForOutcome(self $stage): array
    {
        $options = [];

        foreach ($stage->outcomes() as $outcome) {
            $options[$outcome->value] = $outcome->getLabel();
        }

        return $options;
    }
}
