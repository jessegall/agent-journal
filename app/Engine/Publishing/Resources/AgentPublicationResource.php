<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The files the journal gives one agent.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class AgentPublicationResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  int  $requestedNumber
     * @param  Option<string>  $selectedDigest
     * @param  Option<string>  $deliveryFailure
     * @param  Option<string>  $currentDigest
     * @param  Collection<int, PublicationVersionResource>  $newestVersion
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly int $requestedNumber,
        public readonly Option $selectedDigest = new None(),
        public readonly Option $deliveryFailure = new None(),
        public readonly Option $currentDigest = new None(),
        #[DataCollectionOf(PublicationVersionResource::class)]
        public readonly Collection $newestVersion = new Collection(),
    ) {}
}
