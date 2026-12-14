<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * The settings of a running conversation: its account, model and effort, chosen on the same lists as at the start, while
 * its program keeps working.
 */
final class SettingsMenu extends TerminalMenu
{
    /**
     * @param  string  $line
     * @param  string  $program
     * @param  list<ListPageItemData>  $items
     * @param  array<string, string>  $chosen
     */
    public function __construct(
        public readonly string $line,
        public readonly string $program,
        public readonly array $items,
        public readonly array $chosen,
    ) {}

    #[Override]
    public static function key(): string
    {
        return 'settings';
    }

    #[Override]
    protected function title(): string
    {
        return __('terminals.menus.settings.title');
    }

    #[Override]
    protected function values(): array
    {
        return $this->chosen;
    }

    #[Override]
    protected function sections(): array
    {
        $working = __('terminals.menus.settings.working', ['program' => $this->program]);
        $backTo = __('terminals.menus.settings.back_to', ['program' => $this->program]);

        return [
            Menu::header($this->title(), $this->line),
            Menu::text([$working]),
            Menu::list('settings', $this->items),
            Menu::text([__('terminals.menus.settings.next_start')]),
            Menu::keys([
                MenuKeyData::from([
                    'key' => __('terminals.menus.start.enter'),
                    'label' => __('terminals.menus.start.edit'),
                ]),
                MenuKeyData::from(['key' => __('terminals.menus.settings.switch_key'), 'label' => $backTo]),
                MenuKeyData::from([
                    'key' => __('terminals.menus.start.escape'),
                    'label' => __('terminals.menus.choice.back'),
                ]),
            ]),
        ];
    }
}
