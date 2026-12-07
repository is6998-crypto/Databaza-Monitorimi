<?php

namespace App\Enums;

use App\Enums\Concerns\HasCategoryOptions;
use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum PostponementReason: string implements HasLabel
{
    use HasCategoryOptions;
    use HasTranslatedLabel;

    case Prosecutor = 'prosecutor';
    case Judge = 'judge';
    case DefenceLawyer = 'defence_lawyer';
    case Accused = 'accused';
    case InjuredParty = 'injured_party';
    case Expert = 'expert';
    case Other = 'other';
    case Plaintiff = 'plaintiff';
    case Respondent = 'respondent';
    case Representative = 'representative';

    public static function forCategory(CaseCategory $category): array
    {
        return $category === CaseCategory::Criminal
            ? [self::Prosecutor, self::Judge, self::DefenceLawyer, self::Accused, self::InjuredParty, self::Expert, self::Other]
            : [self::Plaintiff, self::Respondent, self::Representative, self::Judge, self::Expert, self::Other];
    }
}
