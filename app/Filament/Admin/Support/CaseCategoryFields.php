<?php

namespace App\Filament\Admin\Support;

use App\Enums\CaseCategory;
use Closure;
use Filament\Forms\Components\CheckboxList;
use Filament\Tables\Columns\TextColumn;

/**
 * The "kinds of case" setting of departments and divisions (criminal, civil, administrative, commercial) in the
 * reference data: the field, the list column and the CSV column.
 */
final class CaseCategoryFields
{
    public static function checkboxList(): CheckboxList
    {
        return CheckboxList::make('case_categories')
            ->label(__('reference.fields.case_categories'))
            ->helperText(__('reference.help.case_categories'))
            ->options(CaseCategory::options())
            ->columns(['default' => 2, 'md' => 4])
            ->columnSpanFull();
    }

    /**
     * @param  (Closure(mixed): list<string>)|null  $state  the kinds to show, when they come from elsewhere (a court's level)
     */
    public static function column(?Closure $state = null): TextColumn
    {
        $column = TextColumn::make('case_categories')
            ->label(__('reference.fields.case_categories'))
            ->formatStateUsing(fn (mixed $state): string => CaseCategory::fromValue($state)?->getLabel() ?? (string) $state)
            ->badge()
            ->color('gray')
            ->placeholder(__('reference.fields.every_category'))
            ->toggleable();

        return $state === null ? $column : $column->state($state);
    }

    /**
     * CSV column: values separated by "|" or ",", as codes (criminal) or labels (Penale, Criminal, Krivični).
     *
     * @return array{rules: list<string>, resolve: Closure(string): (list<string>|null)}
     */
    public static function csvColumn(): array
    {
        return [
            'rules' => ['nullable', 'string', 'max:255'],
            'resolve' => function (string $value): ?array {
                $values = [];

                foreach (preg_split('/[|,;]/', $value) ?: [] as $part) {
                    $part = mb_strtolower(trim($part));

                    if ($part === '') {
                        continue;
                    }

                    $category = CaseCategory::tryFrom($part) ?? self::fromLabel($part);

                    if ($category === null) {
                        return null;
                    }

                    $values[] = $category->value;
                }

                return array_values(array_unique($values));
            },
        ];
    }

    private static function fromLabel(string $label): ?CaseCategory
    {
        foreach (CaseCategory::cases() as $category) {
            foreach (['sq', 'en', 'sr'] as $locale) {
                if (mb_strtolower(__('enums.case_category.'.$category->value, locale: $locale)) === $label) {
                    return $category;
                }
            }
        }

        return null;
    }
}
