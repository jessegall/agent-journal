<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use Domain\Chat\Broadcasts\CardBadgeShown;
use Domain\Chat\Broadcasts\StartedAgentRowShown;
use Domain\Chat\Entries\StartedAgentRowWriter;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Dto\WorkProgress;
use Domain\Core\Agents\InboxSubject;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Sends a child agent as its row to everyone who reads a chat that lists it, and the badge of that list when it changed.
 */
final readonly class StartedAgentRowSender
{
    /**
     * How long, in seconds, the last sent state of a child agent is kept to compare the next one with.
     */
    private const int KEPT_SECONDS = 86_400;

    /**
     * The key of the card that lists the child agents.
     */
    private const string CARD = 'subagents';

    public function __construct(
        private StartedAgentRowWriter $rows,
        private StartedAgentsBadgeReader $badges,
        private ChatMemberCache $members,
        private Dispatcher $events,
        private Repository $cache,
    ) {}

    /**
     * Sends the row to the readers of each of the chats.
     *
     * @param  AgentContract  $child
     * @param  WorkProgress  $progress
     * @param  list<string>  $subjects  the chats that list it
     */
    public function send(AgentContract $child, WorkProgress $progress, array $subjects): void
    {
        $isBadgeNew = $this->changesBadge($child->id, $progress);
        $drivers = $this->rows->lastRunDriversOf([$child->actorId]);

        foreach ($subjects as $subject) {
            foreach (InboxSubject::inboxIdOf($subject) as $inboxId) {
                $viewerIds = $this->members->idsOf($inboxId);
                $item = $this->rows->rowOf($child, $progress, $inboxId, $drivers);

                $this->events->dispatch(new StartedAgentRowShown($viewerIds, $inboxId, $item));

                if ($isBadgeNew) {
                    $badge = $this->badges->badgeOf($subject);

                    $this->events->dispatch(new CardBadgeShown($viewerIds, $inboxId, self::CARD, $badge));
                }
            }
        }
    }

    /**
     * Whether the child agent began or stopped working, or waiting for the user, since its row was sent last.
     */
    private function changesBadge(string $agentId, WorkProgress $progress): bool
    {
        $needsUser = $progress->waitsForUser() ? 'needs-user' : 'goes-on';
        $state = "{$progress->status->value} {$needsUser}";
        $key = "chat.child-state:{$agentId}";

        if ($this->cache->get($key) === $state) {
            return false;
        }

        $this->cache->put($key, $state, self::KEPT_SECONDS);

        return true;
    }
}
