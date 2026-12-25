<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Drivers\Data\DriverImageData;
use App\Engine\Drivers\Enums\RunLifetime;
use App\Engine\Options\Option;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunFileChange;
use App\Engine\Sessions\Models\DriverRunHookCall;
use Carbon\CarbonImmutable;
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
     * How long an open turn may be silent before nothing is expected of it, in minutes.
     */
    private const int SILENT_TURN_MINUTES = 3;

    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $currentTurnId
     * @param  Option<string>  $workScopeId
     * @param  Option<string>  $hostRunId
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
     * @param  bool  $isInTurn
     * @param  list<string>  $addedSubjects
     * @param  Option<DriverImageData>  $driverImage
     * @param  Option<int>  $contextPercent
     * @param  Option<string>  $folderKey
     * @param  Option<int>  $contextWindow
     * @param  bool  $isActivityRead
     * @param  Option<Carbon>  $newestCallAt
     * @param  Option<self>  $hostRun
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
        public readonly Option $hostRunId,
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
        public readonly bool $isInTurn,
        public readonly array $addedSubjects,
        public readonly Option $driverImage,
        public readonly Option $contextPercent,
        public readonly Option $folderKey,
        public readonly Option $contextWindow,
        public readonly bool $isActivityRead,
        public readonly Option $newestCallAt,
        #[RelatedResourceOf(DriverRun::class)]
        public readonly Option $hostRun,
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

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function subjects(): array
    {
        return [$this->subject, ...$this->addedSubjects];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isActive(): bool
    {
        return ! $this->isEnded && ! $this->isStopRequested;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isWorkingOnTurn(): bool
    {
        $silentSince = CarbonImmutable::now()->subMinutes(self::SILENT_TURN_MINUTES);

        return $this->isInTurn && $this->hasCalled() && $this->newestCallAt->filter($silentSince->isBefore(...))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function spansItsWork(): bool
    {
        return $this->driver::lifetime()->is(RunLifetime::Work);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function machineRun(): self
    {
        if ($this->hostRunId->isEmpty()) {
            return $this;
        }

        return $this->hostRun->getOrThrow(RelationNotSelected::named('hostRun'));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function worksInAgentContainer(): bool
    {
        return $this->machineRun()->type->is(DriverRunType::Turn) && $this->driver::worksInAgentContainer();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasCalled(): bool
    {
        if (! $this->isActivityRead) {
            throw RelationNotSelected::named('hasCalled');
        }

        return $this->newestCallAt->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function lastActiveAt(): CarbonImmutable
    {
        $changedAt = $this->updatedAt->toImmutable();

        if (! $this->hasCalled()) {
            return $changedAt;
        }

        return $this->newestCallAt->map($changedAt->max(...))->getOrElse($changedAt);
    }
}
