<?php

namespace App\Models\Reference;

use App\Models\CourtCase;
use App\Models\Hearing;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 */
class Judge extends ReferenceModel
{
    protected $table = 'judges';

    public static function isTranslatable(): bool
    {
        return false;
    }

    /**
     * @return BelongsTo<Court, $this>
     */
    public function court(): BelongsTo
    {
        return $this->belongsTo(Court::class);
    }

    public static function references(): array
    {
        return [
            ['cases', 'judge_id'],
            ['hearings', 'judge_id'],
        ];
    }

    /**
     * Cases the judge presides over (its profile page lists them).
     *
     * @return HasMany<CourtCase, $this>
     */
    public function cases(): HasMany
    {
        return $this->hasMany(CourtCase::class, 'judge_id');
    }

    /**
     * @return HasMany<Hearing, $this>
     */
    public function hearings(): HasMany
    {
        return $this->hasMany(Hearing::class, 'judge_id');
    }
}
