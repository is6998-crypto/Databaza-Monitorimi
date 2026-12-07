<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The remedy against the first-instance act of the administration (or its silence).
 */
enum AdministrativeRemedy: string implements HasLabel
{
    use HasTranslatedLabel;

    case Appeal = 'appeal';
    case Objection = 'objection';
    case None = 'none';
}
