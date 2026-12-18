<?php

declare(strict_types=1);

namespace Domain\Terminals\Menus;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Http\TerminalMenus\Actions\Choose;
use App\Http\TerminalMenus\Actions\GoBack;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Contracts\MenuSection;
use App\Http\TerminalMenus\Data\MenuButtonData;
use App\Http\TerminalMenus\Data\MenuListData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * One transfer of files between a linked folder and the journal, at the step it is at: comparing, choosing files, on its
 * way, done or failed.
 */
final class TransferMenu extends TerminalMenu
{
    /**
     * @param  string  $heading
     * @param  string  $line
     * @param  list<MenuSection>  $steps
     * @param  Option<string>  $address
     * @param  array<string, string>  $chosen
     */
    public function __construct(
        public readonly string $heading,
        public readonly string $line,
        public readonly array $steps,
        public readonly array $chosen,
        public readonly Option $address = new None(),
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
    public function title(): string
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
            Menu::keys([...$this->chooseKeys(), new GoBack()]),
        ];
    }

    /**
     * Enter, which chooses the marked row; nothing while the screen has no row to choose.
     *
     * @return list<MenuAction>
     */
    private function chooseKeys(): array
    {
        $hasChoice = array_any($this->steps, self::isChoosable(...));

        if (! $hasChoice) {
            return [];
        }

        return [
            new Choose(),
        ];
    }

    /**
     * Whether the user can choose something in the section.
     */
    private static function isChoosable(object $section): bool
    {
        $isChoiceList = $section instanceof MenuListData && $section->isChoosable;

        return $isChoiceList || $section instanceof MenuButtonData;
    }
}
