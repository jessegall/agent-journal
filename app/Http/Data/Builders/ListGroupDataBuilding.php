<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\ListGroupData;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuData;

/**
 * Builds a ListGroupData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ListGroupDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['key', 'label', 'icon', 'total', 'hiddenCount', 'menu'];

    /**
     * The builder with the key set.
     *
     * @param  string  $key
     * @return self
     */
    public function key(string $key): self
    {
        return $this->with('key', $key);
    }

    /**
     * The builder with the section set.
     *
     * @param  Option<string>|string  $section
     * @return self
     */
    public function section(mixed $section): self
    {
        return $this->with('section', $section);
    }

    /**
     * The builder with the label set.
     *
     * @param  string  $label
     * @return self
     */
    public function label(string $label): self
    {
        return $this->with('label', $label);
    }

    /**
     * The builder with the detail set.
     *
     * @param  Option<string>|string  $detail
     * @return self
     */
    public function detail(mixed $detail): self
    {
        return $this->with('detail', $detail);
    }

    /**
     * The builder with the icon set.
     *
     * @param  Icon  $icon
     * @return self
     */
    public function icon(Icon $icon): self
    {
        return $this->with('icon', $icon);
    }

    /**
     * The builder with the mark set.
     *
     * @param  Option<DriverMarkData>|DriverMarkData  $mark
     * @return self
     */
    public function mark(mixed $mark): self
    {
        return $this->with('mark', $mark);
    }

    /**
     * The builder with the total set.
     *
     * @param  int  $total
     * @return self
     */
    public function total(int $total): self
    {
        return $this->with('total', $total);
    }

    /**
     * The builder with the hidden count set.
     *
     * @param  int  $hiddenCount
     * @return self
     */
    public function hiddenCount(int $hiddenCount): self
    {
        return $this->with('hiddenCount', $hiddenCount);
    }

    /**
     * The builder with the is folded set.
     *
     * @param  bool  $isFolded
     * @return self
     */
    public function isFolded(bool $isFolded): self
    {
        return $this->with('isFolded', $isFolded);
    }

    /**
     * The builder with the is gone set.
     *
     * @param  bool  $isGone
     * @return self
     */
    public function isGone(bool $isGone): self
    {
        return $this->with('isGone', $isGone);
    }

    /**
     * The builder with the has head set.
     *
     * @param  bool  $hasHead
     * @return self
     */
    public function hasHead(bool $hasHead): self
    {
        return $this->with('hasHead', $hasHead);
    }

    /**
     * The builder with the menu set.
     *
     * @param  MenuData  $menu
     * @return self
     */
    public function menu(MenuData $menu): self
    {
        return $this->with('menu', $menu);
    }

    /**
     * The builder with the hand over set.
     *
     * @param  Option<PageActionData>|PageActionData  $handOver
     * @return self
     */
    public function handOver(mixed $handOver): self
    {
        return $this->with('handOver', $handOver);
    }

    /**
     * The ListGroupData of the values set; refused while a required value is missing.
     *
     * @return ListGroupData
     *
     * @throws BuildIncomplete
     */
    public function build(): ListGroupData
    {
        return $this->built(ListGroupData::class, self::REQUIRED);
    }
}
