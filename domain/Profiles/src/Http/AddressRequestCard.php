<?php

declare(strict_types=1);

namespace Domain\Profiles\Http;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\RecordCard;
use Domain\Profiles\Data\AddressRequestCardData;
use Domain\Profiles\Data\AddressRequestData;
use Domain\Profiles\Events\AddressRequestEvent;
use Domain\Profiles\Models\AddressRequest;
use Domain\Profiles\Support\AddressRequestReader;
use Override;

/**
 * The card of addresses an agent requested, on which a user allows or denies them.
 */
#[ReloadSignal(AddressRequestEvent::class)]
#[RequiresOptionalDomain(ChatDomain::class)]
#[CardOf(AddressRequest::class, AddressRequestCardData::class, showsOnlyWhereMarked: true)]
final readonly class AddressRequestCard extends RecordCard
{
    public function __construct(private AddressRequestReader $requests, private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return array_any(
            $this->requestsOf([$recordId]),
            static fn (AddressRequestData $request): bool => $request->isWaiting(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function cardsOf(array $recordIds): array
    {
        return AddressRequestCardData::collect($this->requestsOf($recordIds));
    }

    /**
     * The requests as the one who looks at them sees them, by their id.
     *
     * @param  list<string>  $requestIds
     * @return array<string, AddressRequestData>
     */
    private function requestsOf(array $requestIds): array
    {
        $requests = AddressRequest::query()->findMany($requestIds);

        return array_column($this->requests->read($this->current->actor(), $requests), null, 'id');
    }
}
