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
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Sessions\AddedRunSubjects;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Enums\RunCompaction;
use App\Engine\Sessions\Enums\StoppedWork;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Sessions\Models\DriverRunFileChange;
use App\Engine\Sessions\Models\DriverRunHookCall;
use Carbon\CarbonImmutable;
use Illuminate\Container\Container;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Override;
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
     * How long an agent may stand still for a compaction that never reports its end, in minutes.
     */
    private const int COMPACTION_MINUTES = 20;

    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $currentTurnId
     * @param  Option<string>  $workScopeId
     * @param  Option<string>  $hostRunId
     * @param  string  $subject
     * @param  string  $tokenHash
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
     * @param  Option<string>  $reusedTokenHash
     * @param  bool  $isInTurn
     * @param  list<string>  $addedSubjects
     * @param  Option<int>  $contextWindow
     * @param  Option<string>  $executionHost
     * @param  bool  $hasFailed
     * @param  Option<string>  $reportedModel
     * @param  bool  $isGuarded
     * @param  Option<bool>  $skipsPermissions
     * @param  StoppedWork  $stoppedWork
     * @param  RunCompaction  $compaction
     * @param  bool  $isCutShort
     * @param  Option<Collection<int, DriverRunHookCallResource>>  $awaitingNativeRequests
     * @param  Option<Collection<int, DriverRunFileChangeResource>>  $fileChanges
     * @param  Option<Collection<int, DriverRunFileChangeResource>>  $fileChangesInOrder
     * @param  Option<Collection<int, DriverRunHookCallResource>>  $hookCalls
     * @param  Option<DriverRunResource>  $hostRun
     * @param  Option<Collection<int, DriverRunHookCallResource>>  $newestHookCalls
     * @param  Option<Collection<int, DriverRunHookCallResource>>  $newestTurnBounds
     * @param  Option<Collection<int, DriverRunResource>>  $observedRuns
     * @param  Option<Collection<int, DriverRunHookCallResource>>  $refusedStops
     * @param  bool  $isActivityRead
     * @param  Option<Carbon>  $newestCallAt
     * @param  Option<int>  $newestCallNumber
     * @param  Option<bool>  $hasDoneWork
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $currentTurnId,
        public readonly Option $workScopeId,
        public readonly Option $hostRunId,
        public readonly string $subject,
        public readonly string $tokenHash,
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
        public readonly Option $reusedTokenHash,
        public readonly bool $isInTurn,
        public readonly array $addedSubjects,
        public readonly Option $contextWindow,
        public readonly Option $executionHost,
        public readonly bool $hasFailed,
        public readonly Option $reportedModel,
        public readonly bool $isGuarded,
        public readonly Option $skipsPermissions,
        public readonly StoppedWork $stoppedWork,
        public readonly RunCompaction $compaction,
        public readonly bool $isCutShort,
        #[RelatedResourceOf(DriverRunHookCall::class)]
        public readonly Option $awaitingNativeRequests,
        #[RelatedResourceOf(DriverRunFileChange::class)]
        public readonly Option $fileChanges,
        #[RelatedResourceOf(DriverRunFileChange::class)]
        public readonly Option $fileChangesInOrder,
        #[RelatedResourceOf(DriverRunHookCall::class)]
        public readonly Option $hookCalls,
        #[RelatedResourceOf(DriverRun::class)]
        public readonly Option $hostRun,
        #[RelatedResourceOf(DriverRunHookCall::class)]
        public readonly Option $newestHookCalls,
        #[RelatedResourceOf(DriverRunHookCall::class)]
        public readonly Option $newestTurnBounds,
        #[RelatedResourceOf(DriverRun::class)]
        public readonly Option $observedRuns,
        #[RelatedResourceOf(DriverRunHookCall::class)]
        public readonly Option $refusedStops,
        public readonly bool $isActivityRead,
        public readonly Option $newestCallAt,
        public readonly Option $newestCallNumber = new None(),
        public readonly Option $hasDoneWork = new None(),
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
        $added = Container::getInstance()->make(AddedRunSubjects::class)->read($this->id);

        return array_values(array_unique([$this->subject, ...$this->addedSubjects, ...$added]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitsForMessage(): bool
    {
        return $this->isStopRequested && $this->stoppedWork === StoppedWork::Ended;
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
        $isCompacting = $this->compaction->is(RunCompaction::StandsStill);
        $limit = $isCompacting ? self::COMPACTION_MINUTES : self::SILENT_TURN_MINUTES;
        $silentSince = CarbonImmutable::now()->subMinutes($limit);

        return $this->mayWorkOnTurn()
            && $this->hasCalled()
            && $this->newestCallAt->filter($silentSince->isBefore(...))->isDefined();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayWorkOnTurn(): bool
    {
        return $this->isInTurn || $this->compaction->is(RunCompaction::StandsStill);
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
    public function hasDoneWork(): bool
    {
        return $this->hasDoneWork->getOrThrow(RelationNotSelected::named('hasDoneWork'));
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
