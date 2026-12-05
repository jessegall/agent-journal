<?php

declare(strict_types=1);

namespace App\Skills\Enums;

use App\Http\Pages\ListPage\Contracts\ItemFilter;
use App\Http\Pages\ListPage\ItemQuery;
use App\Http\View\Skills\SkillRow;

/**
 * The Skills page's filters: every skill, which it shows when none is chosen, the ones on, or the ones off.
 *
 * @implements ItemFilter<SkillRow>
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
     * @param  ItemQuery<SkillRow>  $query
     */
    public function filter(object $query): void
    {
        $query->where($this->passes(...));
    }

    private function passes(SkillRow $item): bool
    {
        return match ($this) {
            self::All => true,
            self::On => $item->isOn,
            self::Off => ! $item->isOn,
        };
    }
}
