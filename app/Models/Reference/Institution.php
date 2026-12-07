<?php

namespace App\Models\Reference;

/**
 * A public body sued in an administrative case (a ministry, a municipality, an agency), so cases can be counted
 * per institution. Editors keep the list; monitors may add one from the case form.
 *
 * @property string $name_sq
 * @property string|null $name_en
 * @property string|null $name_sr
 */
class Institution extends ReferenceModel
{
    protected $table = 'institutions';

    public static function references(): array
    {
        return [
            ['administrative_case_details', 'institution_id'],
        ];
    }
}
