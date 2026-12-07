<?php

namespace App\Models;

use App\Enums\Appellant;
use App\Enums\DecisionForm;
use App\Enums\DecisionKind;
use App\Enums\ExtraordinaryRemedy;
use App\Enums\StageOutcome;
use App\Enums\StageType;
use App\Models\Reference\Applicant;
use App\Models\Reference\Court;
use App\Models\Reference\CourtBranch;
use App\Models\Reference\Prosecutor;
use App\Services\Deadlines\DeadlineTracker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * One milestone of a case (criminal report, indictment, judgment, appeal…). Each kind of case has its own
 * stages (StageType::forCategory()); some stages ask for more: the form and kinds of a civil decision, the
 * extraordinary remedy of an administrative case, the court that decided an appeal.
 *
 * @property int $id
 * @property int $case_id
 * @property StageType $stage
 * @property Carbon|null $date
 * @property StageOutcome|null $outcome
 * @property DecisionForm|null $decision_form
 * @property list<string>|null $decision_kinds DecisionKind values
 * @property ExtraordinaryRemedy|null $remedy
 * @property int|null $court_id
 * @property int|null $court_branch_id
 * @property int|null $applicant_id
 * @property int|null $prosecutor_id
 * @property bool $is_direct_indictment
 * @property Appellant|null $appellant
 * @property string|null $notes
 * @property-read Applicant|null $applicant
 * @property-read Prosecutor|null $prosecutor
 * @property-read Court|null $court
 * @property-read CourtBranch|null $courtBranch
 */
class CaseStage extends Model
{
    use LogsActivity;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stage' => StageType::class,
            'outcome' => StageOutcome::class,
            'decision_form' => DecisionForm::class,
            'decision_kinds' => 'array',
            'remedy' => ExtraordinaryRemedy::class,
            'appellant' => Appellant::class,
            'date' => 'date',
            'is_direct_indictment' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // The legal time limits of the case are counted from its stages.
        $refresh = function (self $stage): void {
            $case = CourtCase::query()->find($stage->case_id);

            if ($case !== null) {
                app(DeadlineTracker::class)->refresh($case);
            }
        };

        // Answers that do not belong to the stage are not kept (the stage may have been changed in the form).
        static::saving(function (self $stage): void {
            if (! $stage->stage->hasDecisionForm()) {
                $stage->decision_form = null;
            }

            $kinds = array_map(fn (DecisionKind $kind): string => $kind->value, $stage->stage->decisionKinds());
            $stage->decision_kinds = array_values(array_intersect((array) $stage->decision_kinds, $kinds)) ?: null;

            if (! $stage->stage->hasRemedy()) {
                $stage->remedy = null;
            }

            if (! $stage->stage->recordsCourt()) {
                $stage->court_id = null;
                $stage->court_branch_id = null;
            }

            if (! $stage->stage->needsAppellant()) {
                $stage->appellant = null;
            }
        });

        static::saved($refresh);
        static::deleted($refresh);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->useLogName('cases')->logAll()->logExcept(['created_at', 'updated_at'])->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /**
     * @return BelongsTo<CourtCase, $this>
     */
    public function case(): BelongsTo
    {
        return $this->belongsTo(CourtCase::class, 'case_id');
    }

    /**
     * Who filed the criminal report.
     *
     * @return BelongsTo<Applicant, $this>
     */
    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    /**
     * Prosecutor who drafted the indictment.
     *
     * @return BelongsTo<Prosecutor, $this>
     */
    public function prosecutor(): BelongsTo
    {
        return $this->belongsTo(Prosecutor::class);
    }

    /**
     * The court that decided a second-instance stage.
     *
     * @return BelongsTo<Court, $this>
     */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    /**
     * The chamber that decided, when the court has chambers (the Commercial Court's Second Instance Chamber).
     *
     * @return BelongsTo<CourtBranch, $this>
     */
    public function courtBranch(): BelongsTo
    {
        return $this->belongsTo(CourtBranch::class);
    }
}
