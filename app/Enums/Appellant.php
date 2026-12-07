<?php

namespace App\Enums;

use App\Enums\Concerns\HasCategoryOptions;
use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum Appellant: string implements HasLabel
{
    use HasCategoryOptions;
    use HasTranslatedLabel;

    case Prosecutor = 'prosecutor';
    case Defence = 'defence';
    case Accused = 'accused';
    case InjuredParty = 'injured_party';
    case BothParties = 'both_parties';
    case Other = 'other';
    case Plaintiff = 'plaintiff';
    case Respondent = 'respondent';

    public static function forCategory(CaseCategory $category): array
    {
        return $category === CaseCategory::Criminal
            ? [self::Prosecutor, self::Defence, self::Accused, self::InjuredParty, self::BothParties, self::Other]
            : [self::Plaintiff, self::Respondent, self::BothParties, self::Other];
    }
}
