<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * The decision of the administration on a request, in the first and in the second instance.
 */
enum AdministrativeDecision: string implements HasLabel
{
    use HasTranslatedLabel;

    case Approved = 'approved';
    case PartiallyApproved = 'partially_approved';
    case Rejected = 'rejected';
    case Annulled = 'annulled';
    case NoDecision = 'no_decision';

    /**
     * @return array<string, string>
     */
    public static function firstInstanceOptions(): array
    {
        return array_diff_key(self::options(), [self::Annulled->value => true]);
    }
}
