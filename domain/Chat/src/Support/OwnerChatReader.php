<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\QueryLimit;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the main agent above the owners of records, and the chat each was last written in. Each owner is read once for a
 * request, as the list, the filter and the form of a page all show it.
 */
#[Scoped]
final class OwnerChatReader
{
    /**
     * The most agents whose chats one question asks for: each may have some chats, and a question gives back only so many.
     */
    private const int AGENTS_AT_ONCE = 50;

    /**
     * The main agent above each actor, by the id of the actor; none for one that is no agent any more.
     *
     * @var array<string, Option<AgentContract>>
     */
    private array $mainAgents = [];

    /**
     * The chat each actor was last written in, by the id of the viewer and of the actor; none for one without a chat.
     *
     * @var array<string, array<string, Option<InboxContract>>>
     */
    private array $chats = [];

    public function __construct(
        private readonly AgentsApi $agents,
        private readonly InboxesApi $inboxes,
        private readonly CurrentActor $viewer,
    ) {}

    /**
     * The main agent above each actor, or the agent itself, by the id of the actor; an actor that is no agent any more
     * is left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, AgentContract>
     */
    public function mainAgentsOf(array $actorIds): array
    {
        $unread = array_values(array_diff($actorIds, array_keys($this->mainAgents)));

        foreach (array_chunk($unread, QueryLimit::MOST_RECORDS) as $part) {
            $this->mainAgents += self::optionsFor($part, $this->readMainAgents($part));
        }

        return self::definedAmong($this->mainAgents, $actorIds);
    }

    /**
     * The chat each actor was last written in, by the id of the actor, of those the viewer may see.
     *
     * @param  list<string>  $actorIds
     * @return array<string, InboxContract>
     */
    public function chatsOf(array $actorIds): array
    {
        $viewerId = $this->viewer->actor()->actorId();

        $this->chats += [$viewerId => []];

        $known = $this->chats[$viewerId];
        $unread = array_values(array_diff($actorIds, array_keys($known)));

        foreach (array_chunk($unread, self::AGENTS_AT_ONCE) as $part) {
            $known += self::optionsFor($part, $this->readChats($part));
        }

        $this->chats[$viewerId] = $known;

        return self::definedAmong($known, $actorIds);
    }

    /**
     * What was found of each of the actors, by its id, in the order it was found; none for the others.
     *
     * @template T
     *
     * @param  list<string>  $actorIds
     * @param  array<string, T>  $found
     * @return array<string, Option<T>>
     */
    private static function optionsFor(array $actorIds, array $found): array
    {
        $options = array_map(static fn (mixed $value): Option => new Some($value), $found);

        return $options + array_fill_keys($actorIds, new None());
    }

    /**
     * What is known of each of the actors, by its id; one of whom nothing is there is left out.
     *
     * @template T
     *
     * @param  array<string, Option<T>>  $known
     * @param  list<string>  $actorIds
     * @return array<string, T>
     */
    private static function definedAmong(array $known, array $actorIds): array
    {
        $defined = [];

        foreach (array_intersect_key($known, array_fill_keys($actorIds, true)) as $actorId => $option) {
            foreach ($option as $value) {
                $defined[$actorId] = $value;
            }
        }

        return $defined;
    }

    /**
     * Reads the main agent above each actor, by the id of the actor.
     *
     * @param  list<string>  $actorIds
     * @return array<string, AgentContract>
     */
    private function readMainAgents(array $actorIds): array
    {
        $owners = $this->agents->findMany(AgentFilters::forActors($actorIds));
        $known = $owners->all();
        $missing = self::parentIdsMissingFrom($known);

        while ($missing !== []) {
            $parents = $this->agents->findMany(AgentFilters::all()->only($missing))->all();
            $known = [...$known, ...$parents];
            $missing = array_values(array_diff(self::parentIdsMissingFrom($known), $missing));
        }

        return $owners
            ->mapWithKeys(static fn (AgentContract $agent): array => [
                $agent->actorId => self::mainAgentAbove($agent, $known),
            ])
            ->all();
    }

    /**
     * The parents of the agents that are not among them yet.
     *
     * @param  array<string, AgentContract>  $agents
     * @return list<string>
     */
    private static function parentIdsMissingFrom(array $agents): array
    {
        $missing = [];

        foreach ($agents as $agent) {
            foreach ($agent->parentId as $parentId) {
                if (! array_key_exists($parentId, $agents)) {
                    $missing[$parentId] = $parentId;
                }
            }
        }

        return array_values($missing);
    }

    /**
     * The agent no other started, above the agent or itself.
     *
     * @param  AgentContract  $agent
     * @param  array<string, AgentContract>  $agents
     * @return AgentContract
     */
    private static function mainAgentAbove(AgentContract $agent, array $agents): AgentContract
    {
        return $agent->parentId->flatMap(Option::fromArraysValue($agents, ?))
            ->map(self::mainAgentAbove(?, $agents))
            ->getOrElse($agent);
    }

    /**
     * Reads the chat each actor was last written in, by the id of the actor, of those the viewer may see.
     *
     * @param  list<string>  $actorIds
     * @return array<string, InboxContract>
     */
    private function readChats(array $actorIds): array
    {
        $filters = InboxFilters::visibleTo($this->viewer->actor())
            ->withAnyOf($actorIds)
            ->withUsers()
            ->withMembers()
            ->lastWrittenFirst();

        $chats = [];

        foreach ($this->inboxes->findMany($filters) as $chat) {
            foreach (array_intersect($chat->memberActorIds(), $actorIds) as $actorId) {
                $chats[$actorId] ??= $chat;
            }
        }

        return $chats;
    }
}
