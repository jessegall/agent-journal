<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Options\Option;
use App\Http\Data\PageLinkData;
use Domain\Chat\Data\RecordCardData;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Inboxes\Contracts\InboxContract;

/**
 * Links each chat's record cards to their authors, omitting the chat's own agent.
 */
final readonly class RecordCardAuthorReader
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * The cards for each inbox, with agent links resolved together across the cards and inboxes.
     *
     * @param  array<string, RecordCardData>  $cards
     * @param  array<InboxContract>  $inboxes
     * @return array<string, array<string, RecordCardData>>
     */
    public function inInboxes(array $cards, array $inboxes): array
    {
        $agents = $this->agentsOf($cards, $inboxes);
        $shown = [];

        foreach ($inboxes as $inbox) {
            $shown[$inbox->id] = self::inInbox($cards, $inbox, $agents);
        }

        return $shown;
    }

    /**
     * The authors of the cards and agents in the inboxes, newest first by actor id.
     *
     * @param  array<string, RecordCardData>  $cards
     * @param  array<InboxContract>  $inboxes
     * @return array<string, AgentContract>
     */
    private function agentsOf(array $cards, array $inboxes): array
    {
        $authorIds = [];

        foreach ($cards as $card) {
            foreach ($card->authorActorId as $actorId) {
                $authorIds[] = $actorId;
            }
        }

        if ($authorIds === []) {
            return [];
        }

        foreach ($inboxes as $inbox) {
            $authorIds = [...$authorIds, ...$inbox->memberActorIds()];
        }

        $unique = array_unique($authorIds);
        $actorIds = array_values($unique);
        $filters = AgentFilters::forActors($actorIds);

        return $this->agents->findMany($filters)->keyBy('actorId')->all();
    }

    /**
     * The cards of one inbox, omitting the newest member agent as on the chat's agent bar.
     *
     * @param  array<string, RecordCardData>  $cards
     * @param  InboxContract  $inbox
     * @param  array<string, AgentContract>  $agents
     * @return array<string, RecordCardData>
     */
    private static function inInbox(array $cards, InboxContract $inbox, array $agents): array
    {
        if ($agents === []) {
            return $cards;
        }

        $members = array_intersect_key($agents, array_flip($inbox->memberActorIds()));

        foreach (Option::fromValue(array_key_first($members)) as $chatAgentId) {
            unset($agents[$chatAgentId]);
        }

        foreach ($cards as $record => $card) {
            foreach ($card->authorActorId as $actorId) {
                if (isset($agents[$actorId])) {
                    $agent = $agents[$actorId];
                    $href = route('agents.show', $agent->id);
                    $author = PageLinkData::of($agent->name, $href, false);

                    $cards[$record] = $card->withAuthor($author);
                }
            }
        }

        return $cards;
    }
}
