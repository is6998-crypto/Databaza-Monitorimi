<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * How a party of a civil, commercial or administrative case is represented (several answers per party).
 */
enum Representation: string implements HasLabel
{
    use HasTranslatedLabel;

    case Self = 'self';
    case Lawyer = 'lawyer';
    case Authorised = 'authorised';
    case Other = 'other';
}
