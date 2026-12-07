<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The basis of a civil or commercial claim, as the old platform recorded it.
 */
enum CivilLiability: string implements HasLabel
{
    use HasTranslatedLabel;

    case Contractual = 'contractual';
    case NonContractual = 'non_contractual';
    case Other = 'other';
}
