<?php

declare(strict_types=1);

namespace App\Http\Data\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Http\Data\ListFrameData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use App\Http\Menus\Data\MenuData;
use Spatie\LaravelData\Optional;

/**
 * Builds a ListFrameData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class ListFrameDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = [
        'title',
        'actions',
        'views',
        'note',
        'empty',
        'start',
        'itemComponent',
        'slotComponent',
        'forms',
        'dialogs',
    ];

    /**
     * The builder with the title set.
     */
    public function title(string $title): self
    {
        return $this->with('title', $title);
    }

    /**
     * The builder with the actions set.
     */
    public function actions(PageActionSetData $actions): self
    {
        return $this->with('actions', $actions);
    }

    /**
     * The builder with the views set.
     *
     * @param  array<mixed>  $views
     * @return self
     */
    public function views(array $views): self
    {
        return $this->with('views', $views);
    }

    /**
     * The builder with the note set.
     */
    public function note(string|null $note = null): self
    {
        return $this->with('note', $note);
    }

    /**
     * The builder with the empty set.
     */
    public function empty(PageNoticeData $empty): self
    {
        return $this->with('empty', $empty);
    }

    /**
     * The builder with the start set.
     */
    public function start(PageNoticeData|Optional $start): self
    {
        return $this->with('start', $start);
    }

    /**
     * The builder with the item component set.
     */
    public function itemComponent(PageComponentData|Optional $itemComponent): self
    {
        return $this->with('itemComponent', $itemComponent);
    }

    /**
     * The builder with the slot component set.
     */
    public function slotComponent(PageComponentData|Optional $slotComponent): self
    {
        return $this->with('slotComponent', $slotComponent);
    }

    /**
     * The builder with the forms set.
     *
     * @param  array<mixed>  $forms
     * @return self
     */
    public function forms(array $forms): self
    {
        return $this->with('forms', $forms);
    }

    /**
     * The builder with the dialogs set.
     *
     * @param  array<mixed>  $dialogs
     * @return self
     */
    public function dialogs(array $dialogs): self
    {
        return $this->with('dialogs', $dialogs);
    }

    /**
     * The builder with the is list hidden set.
     */
    public function isListHidden(bool $isListHidden): self
    {
        return $this->with('isListHidden', $isListHidden);
    }

    /**
     * The builder with the menu set.
     */
    public function menu(MenuData|null $menu = null): self
    {
        return $this->with('menu', $menu);
    }

    /**
     * The ListFrameData of the values set; refused while a required value is missing.
     *
     * @return ListFrameData
     *
     * @throws BuildIncomplete
     */
    public function build(): ListFrameData
    {
        return $this->built(ListFrameData::class, self::REQUIRED);
    }
}
