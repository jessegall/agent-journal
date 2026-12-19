<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Keys\MenuKey;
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
     * @param  list<TerminalMenuItemData>  $items
     * @param  array<string, string>  $chosen
     * @param  string  $switchKey
     * @param  bool  $isWorking
     */
    public function __construct(
        public readonly string $line,
        public readonly string $program,
        public readonly array $items,
        public readonly array $chosen,
        public readonly string $switchKey,
        public readonly bool $isWorking = false,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'settings';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('terminals.menus.settings.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function values(): array
    {
        return $this->chosen;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function sections(): array
    {
        $sections = [Menu::header($this->title(), $this->line)];

        if ($this->isWorking) {
            $sections[] = Menu::spinner(
                'working',
                __('terminals.menus.settings.working', ['program' => $this->program]),
            );
        }

        return [
            ...$sections,
            Menu::list('settings', $this->items),
            Menu::text([__('terminals.menus.settings.next_start')]),
            Menu::keys($this->keys()),
        ];
    }

    /**
     * Enter to edit, the switch key back to the program when the terminal has one, and Esc back.
     *
     * @return list<MenuAction>
     */
    private function keys(): array
    {
        $edit = MenuAction::edit();

        $back = MenuAction::goBack();

        if ($this->switchKey === 'off') {
            return [$edit, $back];
        }

        $label = __('terminals.menus.settings.back_to', ['program' => $this->program]);
        $switch = MenuAction::named('return_to_program', $label, MenuKey::named($this->switchKey));

        return [$edit, $switch, $back];
    }
}
