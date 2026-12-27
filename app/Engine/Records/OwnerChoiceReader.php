<?php

declare(strict_types=1);

namespace App\Engine\Records;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\Dto\OwnerChoice;
use App\Engine\Records\Enums\OwnerGroup;
use App\Engine\Records\Exceptions\OwnerRefused;

/**
 * Reads which owners an agent named: the word of a group, or the id of one agent or user.
 */
final readonly class OwnerChoiceReader
{
    public function __construct(private RecordTypeRegistry $types, private ActorResolver $actors) {}

    /**
     * The owners of the words; the agent itself, those below it and what users wrote when it named none.
     *
     * @param  string  $words
     * @param  list<OwnerGroup>  $groups  the groups the records are listed by
     * @return OwnerChoice
     *
     * @throws OwnerRefused for words that name no group of these and nobody
     */
    public function read(string $words, array $groups): OwnerChoice
    {
        if ($words === '') {
            return OwnerChoice::ofGroup(OwnerGroup::Mine);
        }

        $named = array_find($groups, static fn (OwnerGroup $group): bool => $group->value === $words);

        foreach (Option::fromValue($named) as $group) {
            return OwnerChoice::ofGroup($group);
        }

        $actorId = $this->types->actorIdOf($words);

        $this->actors->findActor($actorId)->getOrThrow(OwnerRefused::unknown($words, $groups));

        return OwnerChoice::ofActor($actorId);
    }
}
