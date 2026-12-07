<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Phases of a case that have a time limit in law: the Criminal Procedure Code for criminal cases, the Law on
 * Contested Procedure (03/L-006) for civil and commercial cases, the Law on Administrative Conflicts (08/L-182) for
 * administrative cases. Each phase runs from one case stage to another; the numbers are in config/deadlines.php.
 *
 * Most limits bind the court and are followed while they run. A filing limit binds a party (an appeal, a revision,
 * a request of the State Prosecutor): nobody has to file, so it is only checked once the filing is recorded, as
 * filed in time or late, and never counts against the court.
 *
 * The phase of objections to evidence and requests to dismiss the indictment has no limit in the Code, so it has
 * no rule here. Neither has the administrative lawsuit (30 days from the final act, art. 18): the day the party
 * was notified of the final act, and whether it named the remedies, are not recorded (docs/DECISIONS.md).
 */
enum DeadlineRule: string implements HasLabel
{
    use HasTranslatedLabel;

    case Investigation = 'investigation';
    case IndictmentFiling = 'indictment_filing';
    case InitialHearing = 'initial_hearing';
    case MainTrialScheduling = 'main_trial_scheduling';
    case MainTrial = 'main_trial';
    case JudgmentAnnouncement = 'judgment_announcement';
    case JudgmentDrafting = 'judgment_drafting';
    case AppealDecision = 'appeal_decision';

    // Civil and commercial cases (Law 03/L-006 on Contested Procedure).
    case CivilJudgment = 'civil_judgment';
    case CivilAppeal = 'civil_appeal';
    case CivilAppealForwarding = 'civil_appeal_forwarding';
    case CivilRevision = 'civil_revision';
    case CivilProtection = 'civil_protection';

    // Administrative cases (Law 08/L-182 on Administrative Conflicts).
    case AdminJudgmentDelivery = 'admin_judgment_delivery';
    case AdminAppeal = 'admin_appeal';

    /**
     * The kind of case the rule belongs to; commercial cases follow the civil rules.
     */
    public function category(): CaseCategory
    {
        return match (true) {
            str_starts_with($this->value, 'civil_') => CaseCategory::Civil,
            str_starts_with($this->value, 'admin_') => CaseCategory::Administrative,
            default => CaseCategory::Criminal,
        };
    }

    /**
     * @return list<self>
     */
    public static function forCategory(CaseCategory $category): array
    {
        $category = $category === CaseCategory::Commercial ? CaseCategory::Civil : $category;

        return array_values(array_filter(self::cases(), fn (self $rule): bool => $rule->category() === $category));
    }

    /**
     * A limit a party must keep (or the State Prosecutor, for protection of legality), not the court.
     */
    public function isFilingLimit(): bool
    {
        return in_array($this, [self::CivilAppeal, self::CivilRevision, self::CivilProtection, self::AdminAppeal], true);
    }

    /**
     * Values of the limits that bind the court (for judge profiles and reports).
     *
     * @return list<string>
     */
    public static function courtValues(): array
    {
        return array_values(array_map(fn (self $rule): string => $rule->value, array_filter(self::cases(), fn (self $rule): bool => ! $rule->isFilingLimit())));
    }

    /**
     * Stages the limit is counted from; the first one that has a date is used.
     *
     * @return list<StageType>
     */
    public function startStages(): array
    {
        return match ($this) {
            self::Investigation => [StageType::InvestigationOpened],
            self::IndictmentFiling => [StageType::InvestigationClosed],
            self::InitialHearing => [StageType::IndictmentFiled],
            self::MainTrialScheduling => [StageType::IndictmentDecision],
            self::MainTrial => [StageType::MainHearing],
            self::JudgmentAnnouncement => [StageType::MainHearingConcluded],
            self::JudgmentDrafting => [StageType::JudgmentAnnounced],
            // Counted from the day the Court of Appeals received the file; the day of the appeal when that is unknown.
            self::AppealDecision => [StageType::AppealFilesReceived, StageType::AppealFiled],
            // From the end of the main hearing: the date of the main-hearing stage.
            self::CivilJudgment => [StageType::CivilMainHearing],
            // From the delivery of the judgment: the day it was sent to the parties.
            self::CivilAppeal => [StageType::CivilJudgmentSent],
            self::CivilAppealForwarding => [StageType::CivilAppealFiled],
            self::CivilRevision => [StageType::CivilAppealDecisionDelivered],
            // From the delivery of the final decision: the second-instance one, or the first-instance one if nobody appealed.
            self::CivilProtection => [StageType::CivilAppealDecisionDelivered, StageType::CivilJudgmentSent],
            self::AdminJudgmentDelivery => [StageType::AdminJudgmentAnnounced],
            self::AdminAppeal => [StageType::AdminJudgmentReceived],
        };
    }

    /**
     * Stages that end the phase; the first one that has a date is used.
     *
     * @return list<StageType>
     */
    public function endStages(): array
    {
        return match ($this) {
            self::Investigation => [StageType::InvestigationClosed, StageType::IndictmentFiled],
            self::IndictmentFiling => [StageType::IndictmentFiled],
            self::InitialHearing => [StageType::InitialHearing],
            self::MainTrialScheduling => [StageType::MainHearing],
            self::MainTrial => [StageType::MainHearingConcluded, StageType::JudgmentAnnounced],
            self::JudgmentAnnouncement => [StageType::JudgmentAnnounced],
            self::JudgmentDrafting => [StageType::JudgmentDrafted],
            self::AppealDecision => [StageType::AppealDecision],
            self::CivilJudgment => [StageType::CivilJudgmentDrafted, StageType::CivilJudgmentSent],
            self::CivilAppeal => [StageType::CivilAppealFiled],
            self::CivilAppealForwarding => [StageType::CivilAppealForwarded],
            self::CivilRevision => [StageType::CivilRevisionFiled],
            self::CivilProtection => [StageType::CivilProtectionRequested],
            self::AdminJudgmentDelivery => [StageType::AdminJudgmentReceived],
            self::AdminAppeal => [StageType::AdminAppealFiled],
        };
    }

    /**
     * Article of the law (see law()).
     */
    public function article(): string
    {
        return (string) config("deadlines.rules.{$this->value}.article");
    }

    /**
     * The law the limit comes from: "criminal_procedure", "contested_procedure" or "administrative_conflicts".
     */
    public function law(): string
    {
        return (string) config("deadlines.rules.{$this->value}.law", 'criminal_procedure');
    }

    /**
     * Article and law, as shown next to the phase ("Article 153.1 LCP").
     */
    public function citation(): string
    {
        return (string) __('deadlines.article', ['article' => $this->article(), 'law' => __("deadlines.laws.{$this->law()}")]);
    }

    /**
     * The day the law began to apply, when a limit only counts for phases that started on or after it.
     */
    public function inForceFrom(): ?string
    {
        $date = config("deadlines.rules.{$this->value}.in_force_from");

        return is_string($date) && $date !== '' ? $date : null;
    }

    /**
     * The limit for one basis ("standard", "detention", "single_judge", "panel", "extended").
     *
     * @return array{0: int, 1: string}|null [amount, unit]
     */
    public function limit(string $basis): ?array
    {
        $limit = config("deadlines.rules.{$this->value}.{$basis}");

        return is_array($limit) && count($limit) === 2 ? [(int) $limit[0], (string) $limit[1]] : null;
    }
}
