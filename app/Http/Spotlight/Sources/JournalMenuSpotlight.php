<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Sources;

use App\Http\AppContext\Resolvers\ShellDataResolver;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Enums\SpotlightType;
use Override;

/**
 * What the menu of the journal does, such as its colours, the full screen and signing out.
 */
final readonly class JournalMenuSpotlight implements SpotlightSource
{
    public function __construct(private ShellDataResolver $shell) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        $groups = $this->shell->resolve()->journalMenu->groups;
        $actions = array_filter($groups, static fn (MenuGroupData $group): bool => $group->key !== 'pages');
        $items = array_merge(...array_column($actions, 'items'));

        return array_map($this->lineOf(...), $items);
    }

    /**
     * The line that does what the item does, also found by the names of its choices.
     */
    private function lineOf(MenuItemData $item): SpotlightItemData
    {
        return SpotlightItemData::of(SpotlightType::Action, $item, array_column($item->items, 'label'));
    }
}
