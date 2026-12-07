<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The form of a first-instance decision in a civil or commercial case.
 */
enum DecisionForm: string implements HasLabel
{
    use HasTranslatedLabel;

    case Judgment = 'judgment';
    case Ruling = 'ruling';
}
