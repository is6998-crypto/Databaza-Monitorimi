<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * Extraordinary legal remedy in an administrative case. Under Law 08/L-182 the Supreme Court hears revision only;
 * the other two remain for older and imported cases.
 */
enum ExtraordinaryRemedy: string implements HasLabel
{
    use HasTranslatedLabel;

    case Revision = 'revision';
    case ProtectionOfLegality = 'protection_of_legality';
    case ExtraordinaryReview = 'extraordinary_review';

    /**
     * @return list<self>
     */
    public static function current(): array
    {
        return [self::Revision];
    }
}
