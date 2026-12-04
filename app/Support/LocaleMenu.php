<?php

namespace App\Support;

use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * The language entries of a panel's user menu: one per supported locale (APP_SUPPORTED_LOCALES), labelled in its
 * own language, the current one hidden.
 */
final class LocaleMenu
{
    /**
     * @return list<Action>
     */
    public static function items(): array
    {
        $labels = (array) config('courtwatch.locale_labels');

        return array_values(array_map(
            fn (string $locale): Action => Action::make("locale-{$locale}")
                ->label((string) ($labels[$locale] ?? strtoupper($locale)))
                ->icon(Heroicon::OutlinedLanguage)
                ->url(fn (): string => route('locale.switch', $locale))
                ->visible(fn (): bool => app()->getLocale() !== $locale),
            (array) config('courtwatch.supported_locales'),
        ));
    }
}
