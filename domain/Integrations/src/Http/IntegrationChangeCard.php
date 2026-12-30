<?php

declare(strict_types=1);

namespace Domain\Integrations\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Integrations\Data\IntegrationChangeCardData;
use Domain\Integrations\Events\IntegrationChangeEvent;
use Domain\Integrations\Models\IntegrationChange;
use Override;

/**
 * The card of a prepared change, which opens the page it is decided on.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
#[ReloadSignal(IntegrationChangeEvent::class)]
#[CardOf(IntegrationChange::class, IntegrationChangeCardData::class, showsOnlyWhereMarked: true)]
final readonly class IntegrationChangeCard extends RecordCard
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function idsSeenBy(array $recordIds, Actor $viewer): array
    {
        return IntegrationChange::query()->visibleTo($viewer)->whereKey($recordIds)->textsOf('id');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function recordsOf(array $recordIds): iterable
    {
        $changes = IntegrationChange::query()->with('account.describedService')->findMany($recordIds);

        // Read here in one go, so that no card asks for the name of its own agent.
        $actorIds = $changes->map(static fn (IntegrationChange $change): string => $change->actor_id);

        $this->names->namesOf($actorIds->values()->all());

        return $changes;
    }
}
