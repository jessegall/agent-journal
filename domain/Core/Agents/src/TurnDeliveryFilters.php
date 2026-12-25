<?php

declare(strict_types=1);

namespace Domain\Core\Agents;

use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\ResourceFilters;
use Domain\Core\Agents\Models\TurnDelivery;
use Override;

/**
 * Which deliveries of waiting messages to the turns of agents to read.
 *
 * @extends ResourceFilters<TurnDelivery>
 */
final readonly class TurnDeliveryFilters extends ResourceFilters
{
    /**
     * The newest delivery of each of the actors that still waits in the inbox.
     *
     * @param  string  $inboxId
     * @param  list<string>  $actorIds
     * @return self
     */
    public static function newestWaitingIn(string $inboxId, array $actorIds): self
    {
        return self::all()->whereBounded(
            static fn (ModelQuery $query): ModelQuery => $query->inInbox($inboxId)->newestWaitingForActors($actorIds),
        );
    }

    /**
     * The newest first.
     */
    #[Override]
    protected function inDefaultOrder(): static
    {
        return $this->inOrder(static fn (ModelQuery $query): ModelQuery => $query->newestFirst());
    }
}
