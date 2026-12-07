<?php

namespace App\Enums;

use App\Enums\Concerns\HasCategoryOptions;
use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

enum PartyRole: string implements HasLabel
{
    use HasCategoryOptions;
    use HasTranslatedLabel;

    case Accused = 'accused';
    case LegalEntity = 'legal_entity';
    case Plaintiff = 'plaintiff';
    case Respondent = 'respondent';
    case InjuredParty = 'injured_party';
    case Requester = 'requester';

    /**
     * Administrative cases have no respondent party: the respondent body is chosen on the case form.
     */
    public static function forCategory(CaseCategory $category): array
    {
        return match ($category) {
            CaseCategory::Criminal => [self::Accused, self::LegalEntity, self::InjuredParty],
            CaseCategory::Civil, CaseCategory::Commercial => [self::Plaintiff, self::Respondent],
            CaseCategory::Administrative => [self::Plaintiff, self::Requester],
        };
    }

    public function isDefendant(): bool
    {
        return in_array($this, [self::Accused, self::LegalEntity], true);
    }

    public function isCriminal(): bool
    {
        return in_array($this, self::forCategory(CaseCategory::Criminal), true);
    }
}
