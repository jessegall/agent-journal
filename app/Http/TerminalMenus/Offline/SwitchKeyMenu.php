<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Enums\Icon;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\Move;
use App\Http\TerminalMenus\Actions\SetSwitchKey;
use App\Http\TerminalMenus\Attributes\Pregenerated;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The key that switches between a running driver and its settings: a function key from F1 to F12, or off, with the
 * current one chosen.
 */
#[Pregenerated('resources/terminal/offline/switch-key.json')]
final class SwitchKeyMenu extends TerminalMenu
{
    /**
     * The keys that can switch, in the order they are offered.
     *
     * @var list<string>
     */
    private const array KEYS = [
        'F1',
        'F2',
        'F3',
        'F4',
        'F5',
        'F6',
        'F7',
        'F8',
        'F9',
        'F10',
        'F11',
        'F12',
        'off',
    ];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'switch-key';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return $this->text('title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function textPrefix(): string
    {
        return 'core.terminal_menus.offline.switch_key_menu';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        return [
            Menu::header($this->title(), ''),
            Menu::lead([$this->text('explain'), $this->text('off_explain')]),
            Menu::list('keys', array_map($this->keyItem(...), self::KEYS)),
            Menu::keys([new Move(), new Choose(), new GoBack()]),
        ];
    }

    /**
     * The option of one key, chosen while it is the current one.
     */
    private function keyItem(string $key): TerminalMenuItemData
    {
        return TerminalMenuItemData::of($key, $this->labelOf($key), Icon::Terminal, '')
            ->withMark("{state.mark_{$key}}", "{state.current_{$key}}")
            ->onSelect(new SetSwitchKey($key));
    }

    /**
     * The key as the option names it: its own name, or Off.
     */
    private function labelOf(string $key): string
    {
        if ($key === 'off') {
            return $this->text('off');
        }

        return $key;
    }
}
