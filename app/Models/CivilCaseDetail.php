<?php

namespace App\Models;

use App\Enums\CivilLiability;
use App\Models\Reference\DisputeType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Civil and commercial cases: what the dispute is about and what is claimed. The lawsuit, the decision and the
 * remedies are stages; the plaintiffs and respondents are parties.
 *
 * @property int $case_id
 * @property CivilLiability|null $liability
 * @property int|null $dispute_type_id
 * @property string|null $claim_value_eur
 * @property bool|null $legal_aid
 * @property bool|null $mediation_attempted
 * @property-read DisputeType|null $disputeType
 */
class CivilCaseDetail extends Model
{
    use LogsActivity;

    protected $guarded = ['id', 'created_at', 'updated_at'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'liability' => CivilLiability::class,
            'claim_value_eur' => 'decimal:2',
            'legal_aid' => 'boolean',
            'mediation_attempted' => 'boolean',
        ];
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
     * @return BelongsTo<DisputeType, $this>
     */
    public function disputeType(): BelongsTo
    {
        return $this->belongsTo(DisputeType::class);
    }
}
