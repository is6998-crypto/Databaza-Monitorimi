<?php

namespace App\Enums;

use App\Enums\Concerns\HasCategoryOptions;
use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum Participant: string implements HasLabel
{
    use HasCategoryOptions;
    use HasTranslatedLabel;

    case Judge = 'judge';
    case Panel = 'panel';
    case Prosecutor = 'prosecutor';
    case DefenceLawyer = 'defence_lawyer';
    case Accused = 'accused';
    case InjuredParty = 'injured_party';
    case Witness = 'witness';
    case Expert = 'expert';
    case Interpreter = 'interpreter';
    case Public = 'public';
    case Media = 'media';
    case Other = 'other';
    case Plaintiff = 'plaintiff';
    case Respondent = 'respondent';
    case PlaintiffRepresentative = 'plaintiff_representative';
    case RespondentRepresentative = 'respondent_representative';

    public static function forCategory(CaseCategory $category): array
    {
        return $category === CaseCategory::Criminal
            ? [self::Judge, self::Panel, self::Prosecutor, self::DefenceLawyer, self::Accused, self::InjuredParty, self::Witness, self::Expert, self::Interpreter, self::Public, self::Media, self::Other]
            : [self::Judge, self::Plaintiff, self::Respondent, self::PlaintiffRepresentative, self::RespondentRepresentative, self::Witness, self::Expert, self::Interpreter, self::Public, self::Media, self::Other];
    }
}
