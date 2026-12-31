<?php

declare(strict_types=1);

namespace App\Http\TerminalMenus\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\TerminalMenus\Actions\MenuAction;
use App\Http\TerminalMenus\Enums\MenuItemMark;

/**
 * A row of a terminal menu: its label, its line, the detail at its right edge, its mark and what choosing it does.
 */
final class TerminalMenuItemData extends JournalData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Option<string>  $line
     * @param  Option<string>  $mark  a mark, or the screen value that holds one
     * @param  Option<string>  $detail
     * @param  array{}|MenuSelectionData  $onSelect  the action's type and values; empty for a row that only reports
     * @param  Option<string>  $showsWith  the screen value the row shows with, left out while it is empty; none for a row
     *                                     that always shows
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly Option $line,
        public readonly Option $mark,
        public readonly Option $detail,
        public readonly array|MenuSelectionData $onSelect = [],
        public readonly Option $showsWith = new None(),
    ) {}

    /**
     * A row with its key and its label.
     */
    public static function of(string $key, string $label): self
    {
        return self::from([
            'key' => $key,
            'label' => $label,
        ]);
    }

    /**
     * A row with its line under the label and what choosing it does.
     */
    public static function choosing(string $key, string $label, string $line, MenuAction $action): self
    {
        return self::of($key, $label)->withLine($line)->onSelect($action);
    }

    /**
     * The row with a line.
     */
    public function withLine(string $line): self
    {
        return clone ($this, ['line' => new Some($line)]);
    }

    /**
     * The row with a detail at its right edge, such as when it was last used.
     */
    public function withDetail(string $detail): self
    {
        return clone ($this, ['detail' => new Some($detail)]);
    }

    /**
     * The row with its mark and the words that read it at its right edge.
     */
    public function withMark(MenuItemMark $mark, string $detail): self
    {
        return clone ($this, [
            'mark' => new Some($mark->value),
            'detail' => new Some($detail),
        ]);
    }

    /**
     * The row with the mark the scripts fill in under a name of the screen's values.
     */
    public function withMarkOf(string $valueName): self
    {
        return clone ($this, ['mark' => new Some("{state.{$valueName}}")]);
    }

    /**
     * The row, shown only while the screen value of that name holds something.
     */
    public function shownWith(string $valueName): self
    {
        return clone ($this, ['showsWith' => new Some($valueName)]);
    }

    /**
     * The row with what choosing it does.
     */
    public function onSelect(MenuAction $action): self
    {
        return clone ($this, ['onSelect' => $action->selection()]);
    }

    /**
     * The row that does the action with its own key as the argument of that name.
     */
    public function onSelectWithKey(string $action, string $argument): self
    {
        return $this->onSelect(MenuAction::item($action, [$argument => $this->key]));
    }
}
