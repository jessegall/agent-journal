<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Contracts;

use App\Engine\Domains\Contracts\ApiRecord;
use App\Engine\Domains\Exceptions\RelationNotSelected;
use App\Engine\Drivers\Contracts\Driver;
use App\Engine\Options\Option;
use App\Engine\Sessions\Dto\RunOrigin;
use App\Engine\Sessions\Enums\DriverRunType;
use App\Engine\Sessions\Enums\RunCompaction;
use App\Engine\Sessions\Enums\StoppedWork;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;

/**
 * A run of a driver as others get it: whose it is, what it works for and how far it is.
 */
interface DriverRunContract extends ApiRecord
{
    /**
     * The actor whose driver runs.
     */
    public string $actorId { get; }

    /**
     * The record it works for.
     */
    public string $subject { get; }

    /**
     * Whether it is one turn, or a terminal that stays open between turns.
     */
    public DriverRunType $type { get; }

    /**
     * The driver it is on.
     *
     * @var class-string<Driver>
     */
    public string $driver { get; }

    /**
     * When it started.
     */
    public Carbon $createdAt { get; }

    /**
     * When it changed last.
     */
    public Carbon $updatedAt { get; }

    /**
     * The turn it is in; none before the first one.
     *
     * @var Option<string>
     */
    public Option $currentTurnId { get; }

    /**
     * Whether it is over.
     */
    public bool $isEnded { get; }

    /**
     * Whether someone requested it to stop.
     */
    public bool $isStopRequested { get; }

    /**
     * What becomes of the work of its stopped turn; it says nothing of a run nobody stopped.
     */
    public StoppedWork $stoppedWork { get; }

    /**
     * Whether its turn was cut short and no other run took up its work since.
     */
    public bool $isCutShort { get; }

    /**
     * Whether its driver compacts the context of its agent now.
     */
    public RunCompaction $compaction { get; }

    /**
     * Whether a turn runs now: a headless run until it ends, and a terminal from a prompt until its stop.
     */
    public bool $isInTurn { get; }

    /**
     * Whether the turn of the run ended as failed.
     */
    public bool $hasFailed { get; }

    /**
     * The folder it works in; none when it names none.
     *
     * @var Option<string>
     */
    public Option $workingFolder { get; }

    /**
     * The folder that was mounted for it; none when none was.
     *
     * @var Option<string>
     */
    public Option $folderKey { get; }

    /**
     * The period of work it belongs to; none for a run outside one.
     *
     * @var Option<string>
     */
    public Option $workScopeId { get; }

    /**
     * How full its context is, in whole percent; none before its driver reported that.
     *
     * @var Option<int>
     */
    public Option $contextPercent { get; }

    /**
     * At how many tokens its context is full; none before its driver reported that.
     *
     * @var Option<int>
     */
    public Option $contextWindow { get; }

    /**
     * The model its driver last said it works on, by the driver's name of it; none while it said none.
     *
     * @var Option<string>
     */
    public Option $reportedModel { get; }

    /**
     * The machine whose queue its programs wait in; none when its machine is not known.
     *
     * @var Option<string>
     */
    public Option $executionHost { get; }

    /**
     * The number of its newest hook call, which only goes up; none before the first one, or when its activity was not
     * selected.
     *
     * @var Option<int>
     */
    public Option $newestCallNumber { get; }

    /**
     * Where it works: its own id, its actor and its subject.
     */
    public function origin(): RunOrigin;

    /**
     * Everything the turn counts for: what it works for, first, and what else reached it.
     *
     * @return list<string>
     */
    public function subjects(): array;

    /**
     * Whether its agent was stopped from the work, so that only a message starts it again.
     */
    public function waitsForMessage(): bool;

    /**
     * Whether it has not ended and nobody requested it to stop.
     */
    public function isActive(): bool;

    /**
     * Whether the driver works now, so its next hook call is soon to come: its open turn reported something in the
     * last minutes, or its agent stands still for a compaction.
     *
     * @return bool
     *
     * @throws RelationNotSelected when its activity was not selected
     */
    public function isWorkingOnTurn(): bool;

    /**
     * Whether it has a turn open or its agent stands still for a compaction, so it can be working.
     */
    public function mayWorkOnTurn(): bool;

    /**
     * Whether it lasts as long as its work, as its driver says, so nothing of the work follows once it ended.
     */
    public function spansItsWork(): bool;

    /**
     * The run whose container or terminal runs the programs of this one: itself, or for a native agent the run of that
     * driver.
     *
     * @return self
     *
     * @throws RelationNotSelected when that run was not selected
     */
    public function machineRun(): self;

    /**
     * Whether its agent works in a container: a turn on a driver that runs there, or a native agent of one.
     *
     * @return bool
     *
     * @throws RelationNotSelected when the run it works in was not selected
     */
    public function worksInAgentContainer(): bool;

    /**
     * Whether its driver made any hook call.
     *
     * @return bool
     *
     * @throws RelationNotSelected when its activity was not selected
     */
    public function hasCalled(): bool;

    /**
     * Whether it changed a file, ran a command or started an agent.
     *
     * @return bool
     *
     * @throws RelationNotSelected when its activity was not selected
     */
    public function hasDoneWork(): bool;

    /**
     * When it last showed that its driver lives: a change of its own, or the newest hook call.
     *
     * @return CarbonImmutable
     *
     * @throws RelationNotSelected when its activity was not selected
     */
    public function lastActiveAt(): CarbonImmutable;
}
