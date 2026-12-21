<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use App\Http\Enums\IconStatus;
use App\Http\Menus\Data\MenuReferenceData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An item of a list in the panel beside a page: an item of a list page with the group it stands in and a short text at
 * its right end.
 */
#[TypeScript]
class PanelItemData extends ListPageItemData
{
    /**
     * @param  string  $key
     * @param  string  $label
     * @param  Icon  $icon
     * @param  Option<string>  $line
     * @param  Option<IconStatus>  $iconStatus
     * @param  Option<string>  $iconStatusLabel
     * @param  Option<MenuReferenceData>  $contextMenu
     * @param  Option<string>  $href
     * @param  Option<ListItemGroupData>  $group  the group it stands in; none in a list without groups
     * @param  Option<string>  $note  a short text at its right end, such as the number of its record
     * @param  Option<ReaderSettingData>  $setting  a setting to choose on the line itself, such as a priority
     * @param  Option<int>  $complexity  how hard its record is, from 1 to 5
     */
    public function __construct(
        string $key,
        string $label,
        Icon $icon,
        Option $line,
        Option $iconStatus,
        Option $iconStatusLabel,
        Option $contextMenu,
        Option $href,
        public readonly Option $group,
        public readonly Option $note,
        public readonly Option $setting = new None(),
        public readonly Option $complexity = new None(),
    ) {
        parent::__construct(
            key: $key,
            label: $label,
            line: $line,
            icon: $icon,
            iconStatus: $iconStatus,
            iconStatusLabel: $iconStatusLabel,
            contextMenu: $contextMenu,
            href: $href,
        );
    }

    /**
     * The item in a group of its list.
     */
    public function inGroup(ListItemGroupData $group): static
    {
        return clone ($this, ['group' => new Some($group)]);
    }

    /**
     * The item with a short text at its right end.
     */
    public function withNote(string $note): static
    {
        return clone ($this, ['note' => new Some($note)]);
    }

    /**
     * The item with a setting to choose on its line, and how hard its record is when somebody said.
     *
     * @param  ReaderSettingData  $setting
     * @param  Option<int>  $complexity
     * @return static
     */
    public function withLevels(ReaderSettingData $setting, Option $complexity): static
    {
        return clone ($this, ['setting' => new Some($setting), 'complexity' => $complexity]);
    }

    /**
     * The item opening its record at the address, such as in the panel beside a page.
     */
    public function opensAt(string $href): static
    {
        return clone ($this, ['href' => new Some($href)]);
    }

    /**
     * Where its group stands among the groups of the list; an item in no group stands first.
     */
    public function groupPosition(): int
    {
        return $this->group->map(static fn (ListItemGroupData $group): int => $group->position)->getOrElse(0);
    }
}
