<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\Attributes\ReloadSignal;
use Domain\Chat\Attributes\CardOf;
use Domain\Chat\Contracts\RecordCard;
use Domain\Chat\Data\AddressRequestCardData;
use Domain\Profiles\Contracts\ProfilesApi;
use Domain\Profiles\Data\AddressRequestData;
use Domain\Profiles\Events\AddressRequestEvent;
use Domain\Profiles\Models\AddressRequest;
use Override;

/**
 * The card of addresses an agent requested, on which a user allows or denies them.
 */
#[ReloadSignal(AddressRequestEvent::class)]
#[CardOf(AddressRequest::class, AddressRequestCardData::class, showsOnlyWhereMarked: true)]
final readonly class AddressRequestCard extends RecordCard
{
    public function __construct(private ProfilesApi $profiles, private CurrentActor $current) {}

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
        return $this->profiles->addressRequestsFor($this->current->actor(), $requestIds);
    }
}
