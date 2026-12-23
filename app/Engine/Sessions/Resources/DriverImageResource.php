<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\DriverImageStatus;
use App\Engine\Sessions\Models\DriverImageUse;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A built image of the inventory, as the server reads it; never sent to a page.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DriverImageResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $installation
     * @param  string  $machine
     * @param  string  $platform
     * @param  string  $contentKey
     * @param  string  $privateTag
     * @param  Option<string>  $name
     * @param  int  $generation
     * @param  Option<string>  $ownerHash
     * @param  Option<CarbonImmutable>  $expiresAt
     * @param  DriverImageStatus  $status
     * @param  Option<string>  $imageDigest
     * @param  Option<string>  $lastUsedAt
     * @param  Option<string>  $removedAt
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, DriverImageUseResource>  $uses
     */
    public function __construct(
        public readonly string $id,
        public readonly string $installation,
        public readonly string $machine,
        public readonly string $platform,
        public readonly string $contentKey,
        public readonly string $privateTag,
        public readonly Option $name,
        public readonly int $generation,
        public readonly Option $ownerHash,
        public readonly Option $expiresAt,
        public readonly DriverImageStatus $status,
        public readonly Option $imageDigest,
        public readonly Option $lastUsedAt,
        public readonly Option $removedAt,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(DriverImageUse::class)]
        #[DataCollectionOf(DriverImageUseResource::class)]
        public readonly Collection $uses,
    ) {}
}
