<?php

declare(strict_types=1);

namespace App\Http\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What the records of a list can be narrowed to by whose they are: each chat and each other group with records, and the
 * one that is chosen.
 */
final readonly class OwnerFilter
{
    /**
     * @param  list<OwnerGroupTally>  $choices  in the order they stand
     * @param  Option<ChosenOwnerGroup>  $chosen
     */
    public function __construct(public array $choices, public Option $chosen = new None()) {}

    /**
     * How many records all choices hold together.
     */
    public function total(): int
    {
        return array_sum(array_map(static fn (OwnerGroupTally $choice): int => $choice->total(), $this->choices));
    }

    /**
     * How many of the choices are chats.
     */
    public function chatCount(): int
    {
        return count(array_filter($this->choices, static fn (OwnerGroupTally $choice): bool => $choice->isChat()));
    }

    /**
     * Whether the choice is the chosen one.
     */
    public function isChosen(OwnerGroupTally $choice): bool
    {
        return $this->chosen
            ->filter(static fn (ChosenOwnerGroup $chosen): bool => $chosen->group->key === $choice->group->key)
            ->isDefined();
    }
}
