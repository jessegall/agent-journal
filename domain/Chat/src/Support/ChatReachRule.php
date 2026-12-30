<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use Domain\Chat\Models\ChatSettings;
use Domain\Core\Agents\Contracts\OutsideReachRule;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Lets the child agents of an agent read outside their folder, unless a chat of that agent has the setting off.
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
        $closedIds = ChatSettings::query()->keepingInFolder()->pluck('inbox_id')->all();
        $actor = $this->actors->actorOf($mainActorId);

        return $closedIds === [] || ! $this->inboxes->exists(InboxFilters::forActor($actor)->only(...$closedIds));
    }
}
