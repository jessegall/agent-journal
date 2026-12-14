<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Http\TerminalMenus\Data\MenuKeyData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\Sections\MenuButtonData;
use App\Http\TerminalMenus\Sections\MenuFieldData;
use App\Http\TerminalMenus\Sections\MenuHeaderData;
use App\Http\TerminalMenus\Sections\MenuKeysData;
use App\Http\TerminalMenus\Sections\MenuListData;
use App\Http\TerminalMenus\Sections\MenuNoticeData;
use App\Http\TerminalMenus\Sections\MenuProgressData;
use App\Http\TerminalMenus\Sections\MenuTabsData;
use App\Http\TerminalMenus\Sections\MenuTextData;
use App\Http\TerminalMenus\TerminalMenu;
use Override;
use PhpOption\Option;

/**
 * One transfer of files between a linked folder and the journal, at the step it is at: comparing, choosing files, on its
 * way, done or failed.
 */
final class TransferMenu extends TerminalMenu
{
    /**
     * @param  string  $heading
     * @param  string  $line
     * @param  list<MenuButtonData|MenuFieldData|MenuHeaderData|MenuKeysData|MenuListData|MenuNoticeData|MenuProgressData|MenuTabsData|MenuTextData>  $steps
     * @param  Option<string>  $address
     * @param  array<string, string>  $chosen
     */
    public function __construct(
        public readonly string $heading,
        public readonly string $line,
        public readonly array $steps,
        public readonly Option $address,
        public readonly array $chosen,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function key(): string
    {
        return 'transfer';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function title(): string
    {
        return $this->heading;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function refreshAddress(): Option
    {
        return $this->address;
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
        return [
            Menu::header($this->heading, $this->line),
            ...$this->steps,
            Menu::keys([
                ...$this->chooseKeys(),
                MenuKeyData::from([
                    'key' => __('terminals.menus.start.escape'),
                    'label' => __('terminals.menus.choice.back'),
                ]),
            ]),
        ];
    }

    /**
     * Enter, which chooses the marked row; nothing while the screen has no row to choose.
     *
     * @return list<MenuKeyData>
     */
    private function chooseKeys(): array
    {
        $hasChoice = array_any($this->steps, self::isChoosable(...));

        if (! $hasChoice) {
            return [];
        }

        return [
            MenuKeyData::from([
                'key' => __('terminals.menus.start.enter'),
                'label' => __('terminals.menus.transfer.enter'),
            ]),
        ];
    }

    /**
     * Whether the user can choose something in the section.
     */
    private static function isChoosable(object $section): bool
    {
        return $section instanceof MenuListData || $section instanceof MenuButtonData;
    }
}
