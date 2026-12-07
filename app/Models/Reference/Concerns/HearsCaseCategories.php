<?php

namespace App\Models\Reference\Concerns;

use App\Enums\CaseCategory;
use Illuminate\Database\Eloquent\Builder;

/**
 * Departments and divisions say which kinds of case they hear (criminal, civil, administrative, commercial), in
 * `case_categories` (a JSON list of CaseCategory values). The case form offers only those of the case's kind.
 * An empty list means every kind, so a row added without the setting is never hidden.
 *
 * @property list<string>|null $case_categories
 */
trait HearsCaseCategories
{
    protected function casts(): array
    {
        return [
            ...parent::casts(),
            'case_categories' => 'array',
        ];
    }

    public function hearsCategory(CaseCategory $category): bool
    {
        $categories = $this->case_categories ?? [];

        return $categories === [] || in_array($category->value, $categories, true);
    }

    /**
     * Narrows a query to the rows that hear the given kind of case (no change without a kind).
     *
     * @template TBuilder of Builder
     *
     * @param  TBuilder  $query
     * @return TBuilder
     */
    public static function hearingCategory(Builder $query, ?CaseCategory $category): Builder
    {
        if ($category === null) {
            return $query;
        }

        $column = $query->getModel()->qualifyColumn('case_categories');

        return $query->where(fn (Builder $query) => $query
            ->whereNull($column)
            ->orWhereRaw("jsonb_array_length({$column}) = 0")
            ->orWhereJsonContains($column, $category->value));
    }
}
