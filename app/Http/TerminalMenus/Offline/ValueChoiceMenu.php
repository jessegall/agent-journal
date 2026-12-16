<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Offline;

use App\Http\TerminalMenus\Actions\SetValue;
use App\Http\TerminalMenus\Data\MenuListData;
use App\Http\TerminalMenus\Data\TerminalMenuItemData;
use App\Http\TerminalMenus\Menu;
use App\Http\TerminalMenus\TerminalMenu;
use Override;

/**
 * A screen of the installer that sets one value: each row, with its line, sets it to its own choice.
 */
abstract class ValueChoiceMenu extends TerminalMenu
{
    /**
     * The name of the value the screen sets, such as place.
     */
    abstract protected function field(): string;

    /**
     * What each row sets the value to, by the key of the row, top to bottom.
     *
     * @return array<string, string>
     */
    abstract protected function choiceValues(): array;

    /**
     * The list the choices stand in.
     *
     * @param  list<TerminalMenuItemData>  $choices
     * @return MenuListData
     */
    abstract protected function listOf(array $choices): MenuListData;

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
    protected function sections(): array
    {
        $values = $this->choiceValues();
        $choices = array_map($this->choiceOf(...), array_keys($values), array_values($values));

        return [
            $this->header(),
            $this->listOf($choices),
            Menu::choiceKeys(),
        ];
    }

    /**
     * The row of that key, with its line, setting the value to its choice.
     */
    private function choiceOf(string $key, string $value): TerminalMenuItemData
    {
        $lineName = "{$key}_line";
        $line = $this->text($lineName);

        return $this->item($key)->withLine($line)->onSelect(new SetValue($this->field(), $value));
    }
}
