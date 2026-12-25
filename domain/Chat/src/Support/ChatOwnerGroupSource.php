<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Drivers\Contracts\DriverRegistry;
use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Data\PageActionData;
use App\Http\Dto\OwnerGroup;
use App\Http\Dto\OwnerGroupAgent;
use App\Http\Pages\Contracts\OwnerGroupSource;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Illuminate\Support\Collection;
use Override;

/**
 * Puts the records of an agent under the chat of its main agent: the one it was last written in, when it has several.
 * Those of an agent without a chat, or a deleted one that is in none any more, stand together.
 */
final readonly class ChatOwnerGroupSource implements OwnerGroupSource
{
    public function __construct(
        private AgentsApi $agents,
        private InboxesApi $inboxes,
        private DriverRegistry $drivers,
        private ActorNameReader $names,
        private CurrentActor $viewer,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function groupsOf(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $mainAgents = $this->mainAgentsOf($actorIds);
        $gone = $this->goneNamesOf($actorIds, $mainAgents);
        $mainActorIds = self::mainActorIdsOf($mainAgents, $gone);

        $chats = $this->chatsOf(array_values(array_unique($mainActorIds)));
        $groupByChat = $this->groupsOfChats($chats, array_column($mainAgents, null, 'actorId'), $gone);

        return self::groupOfEach($mainActorIds, $chats, $groupByChat);
    }

    /**
     * The group of each actor: that of the chat of its main agent, or the one of all without a chat.
     *
     * @param  array<string, string>  $mainActorIds  the main agent above each actor, by the id of the actor
     * @param  array<string, InboxContract>  $chats  the chat of each main agent, by the id of its actor
     * @param  array<string, OwnerGroup>  $groupByChat  by the id of the chat
     * @return array<string, OwnerGroup>
     */
    private static function groupOfEach(array $mainActorIds, array $chats, array $groupByChat): array
    {
        $groups = [];

        foreach ($mainActorIds as $actorId => $mainActorId) {
            $groups[$actorId] = Option::fromArraysValue($chats, $mainActorId)
                ->map(static fn (InboxContract $chat): OwnerGroup => $groupByChat[$chat->id])
                ->getOrElse(OwnerGroup::withoutChat());
        }

        return $groups;
    }

    /**
     * The names of the actors that are no agent any more, by the id of the actor.
     *
     * @param  list<string>  $actorIds
     * @param  array<string, AgentContract>  $mainAgents
     * @return array<string, string>
     */
    private function goneNamesOf(array $actorIds, array $mainAgents): array
    {
        $goneIds = array_diff($actorIds, array_keys($mainAgents));

        return $this->names->namesOf(array_values($goneIds));
    }

    /**
     * The id of the main agent above each actor, by the id of the actor; a deleted one stands for itself.
     *
     * @param  array<string, AgentContract>  $mainAgents
     * @param  array<string, string>  $gone  the names of the deleted ones, by the id of their actor
     * @return array<string, string>
     */
    private static function mainActorIdsOf(array $mainAgents, array $gone): array
    {
        $ids = array_map(static fn (AgentContract $agent): string => $agent->actorId, $mainAgents);

        foreach (array_keys($gone) as $actorId) {
            $ids[$actorId] = (string) $actorId;
        }

        return $ids;
    }

    /**
     * The group of each chat, by its id: of the agents in it, the one with the lowest number, and of a deleted one only
     * when no other is left.
     *
     * @param  array<string, InboxContract>  $chats  the chat of each main agent, by the id of its actor
     * @param  array<string, AgentContract>  $agents  by the id of their actor
     * @param  array<string, string>  $gone  the names of the deleted ones, by the id of their actor
     * @return array<string, OwnerGroup>
     */
    private function groupsOfChats(array $chats, array $agents, array $gone): array
    {
        $groups = [];

        foreach (new Collection($chats)->groupBy(static fn (InboxContract $chat): string => $chat->id, true) as $inChat) {
            $chat = $inChat->first();
            $present = new Collection($agents)->intersectByKeys($inChat)->sortBy('number')->values();

            if ($present->isEmpty()) {
                $groups[$chat->id] = self::groupOfGone($chat, (string) $inChat->keys()->first(), $gone);

                continue;
            }

            $groups[$chat->id] = $this->groupOfAgent($chat, $present[0], $inChat->count() - 1);
        }

        return $groups;
    }

    /**
     * The main agent above each actor, or the agent itself, by the id of the actor; an actor that is no agent any more
     * is left out.
     *
     * @param  list<string>  $actorIds
     * @return array<string, AgentContract>
     */
    private function mainAgentsOf(array $actorIds): array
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
     * The chat each actor was last written in, by the id of the actor, of those the viewer may see.
     *
     * @param  list<string>  $actorIds
     * @return array<string, InboxContract>
     */
    private function chatsOf(array $actorIds): array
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

    /**
     * The records of the agent and its subagents, under its chat, with how many more agents have records there.
     */
    private function groupOfAgent(InboxContract $chat, AgentContract $agent, int $moreCount): OwnerGroup
    {
        $openAgent = PageActionData::visit(__('chat.owner_groups.open_agent'), route('agents.show', $agent->id));

        return OwnerGroup::ofChat(
            $chat->id,
            $chat->label,
            self::agentWords($agent, $moreCount),
            new OwnerGroupAgent($agent->actorId, $agent->name),
            [self::openChat($chat), $openAgent->withIcon(Icon::Agents)],
        )->withMark($this->drivers->markOf($agent->driver));
    }

    /**
     * The name of the agent, with how many more agents there are beside it.
     */
    private static function agentWords(AgentContract $agent, int $moreCount): string
    {
        if ($moreCount === 0) {
            return $agent->name;
        }

        return __('chat.owner_groups.more', [
            'name' => $agent->name,
            'count' => $moreCount,
        ]);
    }

    /**
     * The records of a deleted agent, under the chat it is still in.
     *
     * @param  InboxContract  $chat
     * @param  string  $actorId
     * @param  array<string, string>  $names  by the id of the actor
     * @return OwnerGroup
     */
    private static function groupOfGone(InboxContract $chat, string $actorId, array $names): OwnerGroup
    {
        $words = __('chat.owner_groups.deleted', ['name' => $names[$actorId]]);
        $agent = new OwnerGroupAgent($actorId, $names[$actorId]);

        return OwnerGroup::ofChat($chat->id, $chat->label, $words, $agent, [self::openChat($chat)])->leftBehind();
    }

    /**
     * The action that opens the chat.
     */
    private static function openChat(InboxContract $chat): PageActionData
    {
        return PageActionData::visit(__('chat.owner_groups.open_chat'), route('chats.show', $chat->id))
            ->withIcon(Icon::Speech);
    }
}
