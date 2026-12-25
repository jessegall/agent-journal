<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRunFileChange;
use App\Engine\Sessions\Models\DriverRunHookCall;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A driver run as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class DriverRunResource extends JournalResource implements DriverRunContract
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $currentTurnId
     * @param  Option<string>  $workScopeId
     * @param  string  $subject
     * @param  string  $tokenHash
     * @param  Option<string>  $reusedTokenHash
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  bool  $isEnded
     * @param  class-string<Driver>  $driver
     * @param  DriverRunType  $type
     * @param  Option<string>  $workingFolder
     * @param  bool  $isStopRequested
     * @param  Option<DriverImageData>  $driverImage
     * @param  Option<int>  $contextPercent
     * @param  Option<string>  $folderKey
     * @param  Option<int>  $contextWindow
     * @param  Collection<int, DriverRunFileChangeResource>  $fileChanges
     * @param  Collection<int, DriverRunFileChangeResource>  $fileChangesInOrder
     * @param  Collection<int, DriverRunHookCallResource>  $hookCalls
     * @param  Collection<int, DriverRunHookCallResource>  $newestHookCalls
     * @param  Collection<int, DriverRunHookCallResource>  $newestTurnBounds
     * @param  Collection<int, DriverRunHookCallResource>  $refusedStops
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $currentTurnId,
        public readonly Option $workScopeId,
        public readonly string $subject,
        public readonly string $tokenHash,
        public readonly Option $reusedTokenHash,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        public readonly bool $isEnded,
        public readonly string $driver,
        public readonly DriverRunType $type,
        public readonly Option $workingFolder,
        public readonly bool $isStopRequested,
        public readonly Option $driverImage,
        public readonly Option $contextPercent,
        public readonly Option $folderKey,
        public readonly Option $contextWindow,
        #[RelatedResourceOf(DriverRunFileChange::class)]
        #[DataCollectionOf(DriverRunFileChangeResource::class)]
        public readonly Collection $fileChanges,
        #[RelatedResourceOf(DriverRunFileChange::class)]
        #[DataCollectionOf(DriverRunFileChangeResource::class)]
        public readonly Collection $fileChangesInOrder,
        #[RelatedResourceOf(DriverRunHookCall::class)]
        #[DataCollectionOf(DriverRunHookCallResource::class)]
        public readonly Collection $hookCalls,
        #[RelatedResourceOf(DriverRunHookCall::class)]
        #[DataCollectionOf(DriverRunHookCallResource::class)]
        public readonly Collection $newestHookCalls,
        #[RelatedResourceOf(DriverRunHookCall::class)]
        #[DataCollectionOf(DriverRunHookCallResource::class)]
        public readonly Collection $newestTurnBounds,
        #[RelatedResourceOf(DriverRunHookCall::class)]
        #[DataCollectionOf(DriverRunHookCallResource::class)]
        public readonly Collection $refusedStops,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function origin(): RunOrigin
    {
        return new RunOrigin($this->id, $this->actorId, $this->subject);
    }
}
