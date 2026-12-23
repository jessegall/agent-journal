<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Options\Option;
use Domain\Core\Agents\Contracts;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Reads in which inboxes someone of another journal takes part, from the origin of their members.
 */
final readonly class OutsiderReader implements Contracts\OutsiderReader
{
    public function __construct(private InboxesApi $inboxes, private ActorOriginReader $origins) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isIn(string $inboxId): bool
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $inbox = $this->inboxes->findMany($filters)->get($inboxId);

        $memberIds = Option::fromValue($inbox)
            ->map(static fn (InboxContract $record): array => $record->memberActorIds())
            ->getOrElse([]);

        return $this->origins->originsOf($memberIds) !== [];
    }
}
