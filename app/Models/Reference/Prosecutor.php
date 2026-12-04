<?php

namespace App\Models\Reference;

use App\Models\CourtCase;
use App\Models\Hearing;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $name
 */
class Prosecutor extends ReferenceModel
{
    protected $table = 'prosecutors';

    public static function isTranslatable(): bool
    {
        return false;
    }

    /**
     * @return BelongsTo<ProsecutionOffice, $this>
     */
    public function prosecutionOffice(): BelongsTo
    {
        return $this->belongsTo(ProsecutionOffice::class);
    }

    public static function references(): array
    {
        return [
            ['cases', 'prosecutor_id'],
            ['hearings', 'prosecutor_id'],
            ['case_stages', 'prosecutor_id'],
        ];
    }

    /**
     * Cases the prosecutor is in charge of (its profile page lists them).
     *
     * @return HasMany<CourtCase, $this>
     */
    public function cases(): HasMany
    {
        return $this->hasMany(CourtCase::class, 'prosecutor_id');
    }

    /**
     * @return HasMany<Hearing, $this>
     */
    public function hearings(): HasMany
    {
        return $this->hasMany(Hearing::class, 'prosecutor_id');
    }
}
