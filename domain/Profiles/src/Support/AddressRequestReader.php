<?php

declare(strict_types=1);

namespace Domain\Profiles\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use Domain\Profiles\Data\AddressRequestData;
use Domain\Profiles\Models\AddressRequest;
use Illuminate\Database\Eloquent\Collection;

/**
 * Reads requests for addresses as a viewer sees them, for the page of a profile and for a chat.
 */
final readonly class AddressRequestReader
{
    public function __construct(private ActorNameReader $names) {}

    /**
     * The requests as the viewer sees them, with their profiles and the names of their agents read at once.
     *
     * @param  Actor  $viewer
     * @param  Collection<int, AddressRequest>  $requests
     * @return list<AddressRequestData>
     */
    public function read(Actor $viewer, Collection $requests): array
    {
        $names = $this->names->namesOfOwnersOrGone($requests);

        return $requests
            ->loadMissing('profile')
            ->map(static fn (AddressRequest $request): AddressRequestData => AddressRequestData::ofRequest(
                $request,
                $names[$request->actor_id],
                $viewer,
            ))
            ->values()
            ->all();
    }
}
