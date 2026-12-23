<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use Domain\Chat\Models\ChatSettings;
use Domain\Core\Agents\Contracts\SubagentReachRule;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Lets the subagents of an agent read outside their folder when a chat of that agent has the setting on.
 */
final readonly class ChatReachRule implements SubagentReachRule
{
    public function __construct(private InboxesApi $inboxes, private ActorResolver $actors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function letsSubagentsReadOutside(string $mainActorId): bool
    {
        $chats = $this->inboxes->findMany(InboxFilters::forActor($this->actors->actorOf($mainActorId)));
        $chatIds = $chats->pluck('id')->values()->all();

        return ChatSettings::query()->inChats($chatIds)->lettingSubagentsReadOutside()->exists();
    }
}
