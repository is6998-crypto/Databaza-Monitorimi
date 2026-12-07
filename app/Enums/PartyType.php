<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasLabel;

/**
 * What a party of a civil, commercial or administrative case is: a person, a company, an institution…
 */
enum PartyType: string implements HasLabel
{
    use HasTranslatedLabel;

    case NaturalPerson = 'natural_person';
    case LegalPerson = 'legal_person';
    case Ngo = 'ngo';
    case Institution = 'institution';
    case Ombudsperson = 'ombudsperson';
    case Lawyer = 'lawyer';
    case Other = 'other';

    /**
     * The types offered for a role (criminal parties have none: their gender says whether they are a company).
     *
     * @return list<self>
     */
    public static function forRole(?PartyRole $role, ?CaseCategory $category): array
    {
        return match (true) {
            $role === PartyRole::Requester => [self::NaturalPerson, self::Lawyer, self::Institution, self::Other],
            $role === PartyRole::Plaintiff && $category === CaseCategory::Administrative => [self::NaturalPerson, self::LegalPerson, self::Ngo, self::Ombudsperson, self::Other],
            in_array($role, [PartyRole::Plaintiff, PartyRole::Respondent], true) => [self::NaturalPerson, self::LegalPerson, self::Ngo, self::Institution, self::Other],
            default => [],
        };
    }

    /**
     * @return array<string, string>
     */
    public static function optionsForRole(?PartyRole $role, ?CaseCategory $category): array
    {
        $options = [];

        foreach (self::forRole($role, $category) as $type) {
            $options[$type->value] = $type->getLabel();
        }

        return $options;
    }

    /**
     * A person has a gender; a company, an organisation or an institution has none.
     */
    public function isPerson(): bool
    {
        return in_array($this, [self::NaturalPerson, self::Lawyer], true);
    }
}
