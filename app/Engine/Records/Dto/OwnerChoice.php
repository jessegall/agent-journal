<?php

declare(strict_types=1);

namespace App\Engine\Records\Dto;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Enums\OwnerGroup;

/**
 * The owners whose records are looked for: a group of them, or one agent or user.
 */
final readonly class OwnerChoice
{
    /**
     * @param  OwnerGroup  $group
     * @param  Option<string>  $actorId  the one agent or user; none for the whole group
     */
    private function __construct(public OwnerGroup $group, public Option $actorId) {}

    /**
     * Every owner of the group.
     */
    public static function ofGroup(OwnerGroup $group): self
    {
        return new self($group, new None());
    }

    /**
     * One agent or user.
     */
    public static function ofActor(string $actorId): self
    {
        return new self(OwnerGroup::All, new Some($actorId));
    }

    /**
     * Whether it leaves nobody out.
     */
    public function isEverybody(): bool
    {
        return $this->group->is(OwnerGroup::All) && $this->actorId->isEmpty();
    }
}
