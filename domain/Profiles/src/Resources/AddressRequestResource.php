<?php

declare(strict_types=1);

namespace Domain\Profiles\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Profiles\Data\ProfileAddressData;
use Domain\Profiles\Enums\AddressRequestStatus;
use Domain\Profiles\Models\Profile;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Addresses agents requested for a profile, as other code reads them.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class AddressRequestResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $profileId
     * @param  string  $actorId
     * @param  list<string>  $joinedActorIds
     * @param  list<ProfileAddressData>  $addresses
     * @param  string  $reason
     * @param  AddressRequestStatus  $status
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<ProfileResource>  $profile
     */
    public function __construct(
        public readonly string $id,
        public readonly string $profileId,
        public readonly string $actorId,
        public readonly array $joinedActorIds,
        #[DataCollectionOf(ProfileAddressData::class)]
        public readonly array $addresses,
        public readonly string $reason,
        public readonly AddressRequestStatus $status,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Profile::class)]
        public readonly Option $profile,
    ) {}
}
