<?php

namespace App\Enums;

use App\Enums\Concerns\HasCategoryOptions;
use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum DelayCause: string implements HasLabel
{
    use HasCategoryOptions;
    use HasTranslatedLabel;

    case Panel = 'panel';
    case Prosecutor = 'prosecutor';
    case Defence = 'defence';
    case Accused = 'accused';
    case Witness = 'witness';
    case Other = 'other';
    case Court = 'court';
    case Plaintiff = 'plaintiff';
    case Respondent = 'respondent';
    case Representative = 'representative';

    public static function forCategory(CaseCategory $category): array
    {
        return $category === CaseCategory::Criminal
            ? [self::Panel, self::Prosecutor, self::Defence, self::Accused, self::Witness, self::Other]
            : [self::Court, self::Plaintiff, self::Respondent, self::Representative, self::Other];
    }
}
