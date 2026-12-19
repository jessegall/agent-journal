<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Data\ListPageItemData;
use App\Http\TerminalMenus\Actions\MenuAction;

/**
 * A row of a terminal screen: a list item with what choosing it does, as plain JSON the shell's menu library runs.
 */
final class TerminalMenuItemData extends ListPageItemData
{
    /**
     * What choosing the row does: the action's type and values; empty for a row that only reports.
     *
     * @var array<string, mixed>
     */
    public array $onSelect = [];

    /**
     * A row with its line under the label and what choosing it does.
     */
    public static function choosing(string $key, string $label, string $line, MenuAction $action): static
    {
        return self::withoutAddress($key, $label, Icon::Terminal)->withLine($line)->onSelect($action);
    }

    /**
     * The item with a detail at its right edge, such as when it was last used.
     */
    public function withDetail(string $detail): static
    {
        return clone ($this, ['markLabel' => new Some($detail)]);
    }

    /**
     * The row with what choosing it does.
     */
    public function onSelect(MenuAction $action): static
    {
        return clone ($this, ['onSelect' => $action->selection()]);
    }
}
