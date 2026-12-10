<?php

declare(strict_types=1);

namespace App\Inboxes\Dtos;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Models\Agent;
use App\Bus\Support\Validation\ValidationOnRead;
use App\Data\Attributes\Rules\DistinctList;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Dto;

/**
 * The complete members of one inbox, each once: one member is valid, and their order never changes the set's key.
 *
 * @deprecated
 */
#[ValidationOnRead]
final class InboxMemberGroup extends Dto
{
    /**
     * @param  list<ActorReference>  $actors
     */
    public function __construct(#[Min(1), DistinctList]
        public readonly array $actors) {}

    /**
     * The members of these actors, refused unless there is at least one and none is named twice.
     *
     * @param  list<ActorReference>  $actors
     */
    public static function of(array $actors): self
    {
        return self::validateAndCreate(['actors' => $actors]);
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
     * The ids of the members that are users.
     *
     * @return list<string>
     */
    public function userIds(): array
    {
        return $this->idsOfType(User::storedType());
    }

    /**
     * The ids of the members that are agents.
     *
     * @return list<string>
     */
    public function agentIds(): array
    {
        return $this->idsOfType(Agent::storedType());
    }

    /**
     * @return list<string>
     */
    private function idsOfType(string $type): array
    {
        $ofType = array_filter($this->actors, static fn (ActorReference $actor) => $actor->type === $type);

        return array_values(array_map(static fn (ActorReference $actor) => $actor->id, $ofType));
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
