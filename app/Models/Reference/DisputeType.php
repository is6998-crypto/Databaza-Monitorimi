<?php

namespace App\Models\Reference;

use App\Models\Reference\Concerns\HearsCaseCategories;

/**
 * What a civil or commercial dispute is about (property, labour, insolvency…). Each type says which kinds of case
 * it applies to, so the commercial form offers the commercial list.
 *
 * @property string $name_sq
 * @property string|null $name_en
 * @property string|null $name_sr
 * @property string|null $code
 */
class DisputeType extends ReferenceModel
{
    use HearsCaseCategories;

    protected $table = 'dispute_types';

    public static function references(): array
    {
        return [
            ['civil_case_details', 'dispute_type_id'],
        ];
    }
}
