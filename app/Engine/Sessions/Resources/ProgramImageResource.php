<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\ProgramImageStatus;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A built image of the inventory, as the server reads it; never sent to a page.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class ProgramImageResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $installation
     * @param  string  $machine
     * @param  string  $platform
     * @param  string  $contentKey
     * @param  string  $privateTag
     * @param  int  $generation
     * @param  ProgramImageStatus  $state
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<string>  $ownerHash
     * @param  Option<CarbonImmutable>  $expiresAt
     * @param  Option<string>  $imageDigest
     * @param  Option<string>  $lastUsedAt
     * @param  Option<string>  $removedAt
     * @param  Collection<int, ProgramImageUseResource>  $uses
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $installation,
        public readonly string $machine,
        public readonly string $platform,
        public readonly string $contentKey,
        public readonly string $privateTag,
        public readonly int $generation,
        public readonly ProgramImageStatus $state,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly Option $ownerHash = new None(),
        public readonly Option $expiresAt = new None(),
        public readonly Option $imageDigest = new None(),
        public readonly Option $lastUsedAt = new None(),
        public readonly Option $removedAt = new None(),
        #[DataCollectionOf(ProgramImageUseResource::class)]
        public readonly Collection $uses = new Collection(),
    ) {}
}
