<?php

namespace App\Filament\Admin\Support;

use Filament\Forms\Components\RichEditor\RichEditorTool;
use Illuminate\Support\Js;

/**
 * Buttons on a rich editor's toolbar that type the two Albanian letters most keyboards lack, ë and ç.
 * A click types the small letter; with Shift held it types the capital (Ë, Ç).
 */
final class AlbanianLetters
{
    /**
     * Letter => tool name, for the editor's toolbarButtons().
     *
     * @var array<string, string>
     */
    public const TOOLS = [
        'ë' => 'letterE',
        'ç' => 'letterC',
    ];

    /**
     * @return array<RichEditorTool>
     */
    public static function tools(): array
    {
        return array_map(
            fn (string $letter, string $name): RichEditorTool => self::tool($name, $letter),
            array_keys(self::TOOLS),
            self::TOOLS,
        );
    }

    /**
     * @return list<string>
     */
    public static function toolbarGroup(): array
    {
        return array_values(self::TOOLS);
    }

    private static function tool(string $name, string $letter): RichEditorTool
    {
        $capital = mb_strtoupper($letter);
        $hint = __('app.editor.letter', ['letter' => $letter, 'capital' => $capital]);

        return RichEditorTool::make($name)
            ->label($letter)
            ->hiddenLabel(false)
            ->activeStyling(false)
            ->jsHandler('$getEditor()?.chain().focus().insertContent($event.shiftKey ? '.Js::from($capital).' : '.Js::from($letter).').run()')
            ->extraAttributes([
                'class' => 'cw-letter-tool',
                'data-letter' => $letter,
                'aria-label' => e($hint),
                'x-tooltip' => '{ content: '.Js::from($hint).', theme: $store.theme }',
            ]);
    }
}
