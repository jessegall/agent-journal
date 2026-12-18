<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\ProgramImageData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\Enums\DriverRunType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A driver run as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class DriverRunResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  string  $subject
     * @param  string  $tokenHash
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isEnded
     * @param  class-string<Driver>  $driver
     * @param  DriverRunType  $type
     * @param  bool  $isStopRequested
     * @param  Option<string>  $workingFolder
     * @param  Option<ProgramImageData>  $programImage
     * @param  Option<string>  $currentTurnId
     * @param  Option<int>  $contextPercent
     * @param  Collection<int, DriverRunFileChangeResource>  $fileChanges
     * @param  Collection<int, DriverRunFileChangeResource>  $fileChangesInOrder
     * @param  Collection<int, DriverRunHookCallResource>  $hookCalls
     * @param  Collection<int, DriverRunHookCallResource>  $newestHookCalls
     * @param  Collection<int, DriverRunHookCallResource>  $newestTurnBounds
     * @param  Collection<int, DriverRunHookCallResource>  $refusedStops
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $subject,
        public readonly string $tokenHash,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isEnded,
        public readonly string $driver,
        public readonly DriverRunType $type,
        public readonly bool $isStopRequested,
        public readonly Option $workingFolder = new None(),
        public readonly Option $programImage = new None(),
        public readonly Option $currentTurnId = new None(),
        public readonly Option $contextPercent = new None(),
        #[DataCollectionOf(DriverRunFileChangeResource::class)]
        public readonly Collection $fileChanges = new Collection(),
        #[DataCollectionOf(DriverRunFileChangeResource::class)]
        public readonly Collection $fileChangesInOrder = new Collection(),
        #[DataCollectionOf(DriverRunHookCallResource::class)]
        public readonly Collection $hookCalls = new Collection(),
        #[DataCollectionOf(DriverRunHookCallResource::class)]
        public readonly Collection $newestHookCalls = new Collection(),
        #[DataCollectionOf(DriverRunHookCallResource::class)]
        public readonly Collection $newestTurnBounds = new Collection(),
        #[DataCollectionOf(DriverRunHookCallResource::class)]
        public readonly Collection $refusedStops = new Collection(),
    ) {}
}
