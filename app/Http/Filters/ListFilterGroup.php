<?php

declare(strict_types=1);

namespace App\Http\Filters;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Http\Filters\Contracts\ListFilter;
use App\Http\Support\ListPageAddress;
use BackedEnum;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One property a list is narrowed by, such as who has a task: a title and its choices, of which one is on at a time. The
 * first choice is on while the address names none, and leaves the address.
 */
final readonly class ListFilterGroup
{
    /**
     * The most choices that stand in the menu itself; a longer group is one line there that opens a list of its own.
     */
    private const int MENU_CHOICES_LIMIT = 8;

    /**
     * @param  string  $name  the value of the address that holds the choice
     * @param  string  $title
     * @param  array<string, string>  $choices  what each choice is called, by its value
     * @param  Closure(Builder<covariant Model>, string): void  $narrow  narrows the list to the choice with the value,
     *                                                                   also to the first
     * @param  bool  $isCounted  whether each choice says how many records it leaves
     * @param  array<string, int>  $counts  how many records a choice leaves, for those that are counted already
     * @param  Option<string>  $searchHint  what stands in the field that finds a choice; none for a group without one
     */
    public function __construct(
        public string $name,
        public string $title,
        public array $choices,
        public Closure $narrow,
        public bool $isCounted = false,
        public array $counts = [],
        public Option $searchHint = new None(),
    ) {}

    /**
     * The filters of an enum: a counted choice per case.
     *
     * @param  class-string<ListFilter&BackedEnum>  $type
     * @return self
     */
    public static function ofFilters(string $type): self
    {
        $choices = [];

        foreach ($type::cases() as $filter) {
            $choices[strval($filter->value)] = $filter->label();
        }

        return new self(
            ListPageAddress::FILTER,
            __('core.list.filter_menu.filter'),
            $choices,
            static function (Builder $query, string $value) use ($type): void {
                $type::from($value)->filter($query);
            },
            true,
        );
    }

    /**
     * What stands in the field that finds a choice; none for a short group that asks for none, whose choices all stand in
     * the menu.
     *
     * @return Option<string>
     */
    public function searchField(): Option
    {
        if ($this->searchHint->isEmpty() && count($this->choices) > self::MENU_CHOICES_LIMIT) {
            return new Some(__('core.list.filter_menu.find'));
        }

        return $this->searchHint;
    }

    /**
     * The value of the choice that is on while the address names none.
     */
    public function firstValue(): string
    {
        return (string) array_key_first($this->choices);
    }

    /**
     * The value of the choice the address names; the first one when it names none of the group.
     */
    public function chosenIn(ListPageAddress $address): string
    {
        $value = $address->groupValue($this->name);

        if (array_key_exists($value, $this->choices)) {
            return $value;
        }

        return $this->firstValue();
    }
}
