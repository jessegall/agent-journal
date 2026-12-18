<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Actions\Edit;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Domain\Terminals\Menus\Actions\ReturnToProgram;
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
        $edit = new Edit();

        $back = new GoBack();

        if ($this->switchKey === 'off') {
            return [
                $edit,
                $back,
            ];
        }

        $switch = new ReturnToProgram($this->program, $this->switchKey);

        return [
            $edit,
            $switch,
            $back,
        ];
    }
}
