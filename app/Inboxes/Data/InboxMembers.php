<?php

declare(strict_types=1);

namespace App\Inboxes\Data;

use App\Inboxes\Exceptions\InvalidInboxMembers;
use App\Support\ActorReference;
use Spatie\LaravelData\Dto;

/**
 * The complete members of one inbox, each once: one member is valid, and their order never changes the set's key.
 */
final class InboxMembers extends Dto
{
    /**
     * @param  list<ActorReference>  $actors
     *
     * @throws InvalidInboxMembers
     */
    public function __construct(public readonly array $actors)
    {
        $names = self::namesOf($actors);

        if ($names === [] || count(array_unique($names)) !== count($names)) {
            throw InvalidInboxMembers::distinctMembersRequired();
        }
    }

    /**
     * The address of this exact set: the sha256 of its members' text, sorted.
     */
    public function key(): string
    {
        $names = self::namesOf($this->actors);
        sort($names, SORT_STRING);

        return hash('sha256', json_encode($names, JSON_THROW_ON_ERROR));
    }

    /**
     * @param  list<ActorReference>  $actors
     * @return list<string>
     */
    private static function namesOf(array $actors): array
    {
        return array_map(static fn (ActorReference $actor) => $actor->text(), $actors);
    }
}
