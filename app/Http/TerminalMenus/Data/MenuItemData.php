<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Actions\MenuAction;

/**
 * A row of a terminal screen: a list item with what choosing it does, as plain JSON the shell's menu library runs.
 */
final class MenuItemData extends ListPageItemData
{
    /**
     * What choosing the row does: the action's type and values; empty for a row that only reports.
     *
     * @var array<string, mixed>
     */
    public array $onSelect = [];

    /**
     * The row with what choosing it does.
     */
    public function onSelect(MenuAction $action): static
    {
        return clone ($this, ['onSelect' => $action->selection()]);
    }
}
