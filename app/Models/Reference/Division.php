<?php

namespace App\Models\Reference;

use App\Models\Reference\Concerns\HearsCaseCategories;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Division extends ReferenceModel
{
    use HearsCaseCategories;

    protected $table = 'divisions';

    /**
     * @return BelongsTo<Department, $this>
     */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public static function references(): array
    {
        return [
            ['cases', 'division_id'],
        ];
    }
}
