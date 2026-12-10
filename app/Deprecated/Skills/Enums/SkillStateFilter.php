<?php

declare(strict_types=1);

namespace App\Deprecated\Skills\Enums;

use App\Deprecated\Http\ListPage\ItemQuery;
use App\Deprecated\Http\Pages\ListPage\Contracts\ItemFilter;
use App\Deprecated\Http\View\Skills\SkillItem;

/**
 * The Skills page's filters: every skill, which it shows when none is chosen, the ones on, or the ones off.
 *
 * @implements ItemFilter<SkillItem>
 *
 * @deprecated
 */
enum SkillStateFilter: string implements ItemFilter
{
    case All = '';
    case On = 'on';
    case Off = 'off';

    public function label(): string
    {
        return match ($this) {
            self::All => 'All',
            self::On => 'On',
            self::Off => 'Off',
        };
    }

    /**
     * @param  ItemQuery<SkillItem>  $query
     */
    public function filter(object $query): void
    {
        $query->where($this->passes(...));
    }

    private function passes(SkillItem $item): bool
    {
        return match ($this) {
            self::All => true,
            self::On => $item->isOn,
            self::Off => ! $item->isOn,
        };
    }
}
