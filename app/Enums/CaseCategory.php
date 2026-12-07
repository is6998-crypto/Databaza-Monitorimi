<?php

namespace App\Enums;

use App\Enums\Concerns\HasTranslatedLabel;
use Filament\Support\Contracts\HasDescription;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/**
 * The four kinds of case the courts register: criminal, civil, administrative and commercial.
 * A case's category follows from its type; registering a case starts with choosing one, and each
 * category has its own form.
 */
enum CaseCategory: string implements HasDescription, HasIcon, HasLabel
{
    use HasTranslatedLabel;

    case Criminal = 'criminal';
    case Civil = 'civil';
    case Administrative = 'administrative';
    case Commercial = 'commercial';

    /**
     * @return list<CaseType>
     */
    public function types(): array
    {
        return array_values(array_filter(CaseType::cases(), fn (CaseType $type): bool => $type->category() === $this));
    }

    /**
     * @return list<string> the stored values of the types in this category, for queries.
     */
    public function typeValues(): array
    {
        return array_map(fn (CaseType $type): string => $type->value, $this->types());
    }

    /**
     * Civil, administrative and commercial have one type each: it is set without asking.
     */
    public function onlyType(): ?CaseType
    {
        $types = $this->types();

        return count($types) === 1 ? $types[0] : null;
    }

    /**
     * @return array<string, string> value => label of the types in this category.
     */
    public function typeOptions(): array
    {
        $options = [];

        foreach ($this->types() as $type) {
            $options[$type->value] = $type->getLabel();
        }

        return $options;
    }

    public function getDescription(): string
    {
        return __('cases.categories.'.$this->value);
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Criminal => Heroicon::OutlinedScale,
            self::Civil => Heroicon::OutlinedUsers,
            self::Administrative => Heroicon::OutlinedBuildingLibrary,
            self::Commercial => Heroicon::OutlinedBriefcase,
        };
    }

    public static function fromValue(mixed $value): ?self
    {
        return $value instanceof self ? $value : self::tryFrom((string) $value);
    }
}
