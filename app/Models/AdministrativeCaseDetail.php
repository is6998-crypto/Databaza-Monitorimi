<?php

namespace App\Models;

use App\Enums\AdministrativeDecision;
use App\Enums\AdministrativeRemedy;
use App\Models\Reference\Institution;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Administrative cases: the respondent institution and the procedure before the administration, which happens
 * once, before the court case. The court procedure is in the stages, the plaintiff and requester are parties.
 *
 * @property int $case_id
 * @property int|null $institution_id
 * @property AdministrativeDecision|null $first_instance_decision
 * @property Carbon|null $first_instance_decision_date
 * @property bool|null $decision_reasoned
 * @property Carbon|null $decision_received_date
 * @property AdministrativeRemedy|null $legal_remedy against the first-instance decision, or its silence
 * @property Carbon|null $legal_remedy_date
 * @property AdministrativeDecision|null $second_instance_outcome
 * @property Carbon|null $second_instance_decision_date
 * @property-read Institution|null $institution
 */
class AdministrativeCaseDetail extends Model
{
    use LogsActivity;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'first_instance_decision' => AdministrativeDecision::class,
            'first_instance_decision_date' => 'date',
            'decision_reasoned' => 'boolean',
            'decision_received_date' => 'date',
            'legal_remedy' => AdministrativeRemedy::class,
            'legal_remedy_date' => 'date',
            'second_instance_outcome' => AdministrativeDecision::class,
            'second_instance_decision_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Without a remedy there is no second instance.
        static::saving(function (self $details): void {
            if ($details->legal_remedy === AdministrativeRemedy::None) {
                $details->legal_remedy_date = null;
                $details->second_instance_outcome = null;
                $details->second_instance_decision_date = null;
            }

            if ($details->first_instance_decision === AdministrativeDecision::NoDecision) {
                $details->first_instance_decision_date = null;
                $details->decision_reasoned = null;
                $details->decision_received_date = null;
            }
        });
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
     * The respondent body.
     *
     * @return BelongsTo<Institution, $this>
     */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class);
    }
}
