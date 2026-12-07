<?php

namespace App\Enums\Concerns;

use App\Enums\CaseCategory;

/**
 * Answer lists that depend on the kind of case: a civil hearing offers the plaintiff and the respondent, a criminal
 * one the prosecutor and the accused. Without a kind (a filter over every case) all answers are offered.
 */
trait HasCategoryOptions
{
    /**
     * @return list<self>
     */
    abstract public static function forCategory(CaseCategory $category): array;

    /**
     * @return list<self>
     */
    public static function casesFor(?CaseCategory $category): array
    {
        return $category === null ? self::cases() : self::forCategory($category);
    }

    /**
     * @return array<string, string> value => label
     */
    public static function optionsFor(?CaseCategory $category): array
    {
        $options = [];

        foreach (self::casesFor($category) as $case) {
            $options[$case->value] = $case->getLabel();
        }

        return $options;
    }

    /**
     * @return list<string>
     */
    public static function valuesFor(?CaseCategory $category): array
    {
        return array_map(fn (self $case): string => $case->value, self::casesFor($category));
    }
}
