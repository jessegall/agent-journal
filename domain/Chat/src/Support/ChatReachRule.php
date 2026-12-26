<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Domains\Ids;
use Domain\Chat\Models\ChatSettings;
use Domain\Core\Agents\Contracts\OutsideReachRule;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Lets the child agents of an agent read outside their folder when a chat of that agent has the setting on.
 */
final readonly class ChatReachRule implements OutsideReachRule
{
    public function __construct(private InboxesApi $inboxes, private ActorResolver $actors) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function letsReadOutside(string $mainActorId): bool
    {
        $filters = InboxFilters::forActor($this->actors->actorOf($mainActorId));
        $chatIds = $this->inboxes->findMany($filters, new Ids());

        return ChatSettings::query()->inChats($chatIds)->lettingReadOutside()->exists();
    }
}
