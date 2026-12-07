<?php

namespace App\Enums;

use App\Enums\Concerns\HasCategoryOptions;
use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum PhoneUser: string implements HasLabel
{
    use HasCategoryOptions;
    use HasTranslatedLabel;

    case Judge = 'judge';
    case Prosecutor = 'prosecutor';
    case DefenceLawyer = 'defence_lawyer';
    case Accused = 'accused';
    case InjuredParty = 'injured_party';
    case Public = 'public';
    case Other = 'other';
    case Plaintiff = 'plaintiff';
    case Respondent = 'respondent';
    case Representative = 'representative';

    public static function forCategory(CaseCategory $category): array
    {
        return $category === CaseCategory::Criminal
            ? [self::Judge, self::Prosecutor, self::DefenceLawyer, self::Accused, self::InjuredParty, self::Public, self::Other]
            : [self::Judge, self::Plaintiff, self::Respondent, self::Representative, self::Public, self::Other];
    }
}
