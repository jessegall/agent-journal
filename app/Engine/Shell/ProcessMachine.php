<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Shell\Contracts\ProcessLauncher;
use App\Engine\Shell\Data\UsedMemoryData;

/**
 * The machine one process runs on, the container of its agent or a user's own machine, and what it says of that
 * process.
 */
final readonly class ProcessMachine
{
    /**
     * @param  ProcessLauncher  $launcher
     * @param  string  $actorId  the actor whose container or terminal it is
     * @param  string  $runId  the run it belongs to
     * @param  string  $processId
     * @param  Option<string>  $machineId  of its place; none beside its agent
     */
    public function __construct(
        private ProcessLauncher $launcher,
        private string $actorId,
        private string $runId,
        private string $processId,
        private Option $machineId = new None(),
    ) {}

    /**
     * Why nothing can run there now; none when it can.
     *
     * @return Option<string>
     */
    public function refusal(): Option
    {
        return $this->launcher->refusalFor($this->actorId);
    }

    /**
     * Starts the process with its command; false when the machine did not take it.
     *
     * @param  string  $command
     * @param  string  $token
     * @param  bool  $isExternal
     * @param  Option<string>  $workingFolder
     * @return bool
     */
    public function start(
        string $command,
        string $token,
        bool $isExternal,
        Option $workingFolder = new None(),
    ): bool {
        $start = new ProcessStartOptions(
            $this->processId,
            $this->actorId,
            $this->runId,
            $command,
            $token,
            $isExternal,
            $this->machineId,
            $workingFolder,
        );

        return $this->launcher->start($start);
    }

    /**
     * Whether the machine took the start of the process.
     */
    public function isHandedOver(): bool
    {
        return $this->launcher->isHandedOver($this->actorId, $this->processId);
    }

    /**
     * What the process printed until now; none when the machine has nothing of it.
     *
     * @return Option<string>
     */
    public function output(): Option
    {
        return $this->launcher->outputOf($this->actorId, $this->processId);
    }

    /**
     * When the process last printed something, in seconds; none when it printed nothing.
     *
     * @return Option<int>
     */
    public function lastPrintedAt(): Option
    {
        return $this->launcher->lastPrintedAt($this->actorId, $this->processId);
    }

    /**
     * The processor time the process used, in seconds; none where only the waiter of a terminal reads it.
     *
     * @return Option<float>
     */
    public function usedSeconds(): Option
    {
        return $this->launcher->usedSecondsOf($this->actorId, $this->processId);
    }

    /**
     * The most memory the process used; none when the machine did not measure it.
     *
     * @return Option<UsedMemoryData>
     */
    public function usedMemory(): Option
    {
        return $this->launcher->usedMemoryOf($this->actorId, $this->processId);
    }

    /**
     * The exit code of the process, whose end was not reported; none while it runs.
     *
     * @return Option<int>
     */
    public function unreportedEnd(): Option
    {
        return $this->unreportedEndOf($this->processId);
    }

    /**
     * The exit code of one segment of the process, whose end was not reported; none while it runs.
     *
     * @param  string  $segmentId
     * @return Option<int>
     */
    public function unreportedEndOf(string $segmentId): Option
    {
        return $this->launcher->unreportedEndOf($this->actorId, $segmentId);
    }

    /**
     * Whether the process or one of its segments is seen running.
     *
     * @param  list<string>  $segmentIds
     * @return bool
     */
    public function isSeenRunning(array $segmentIds): bool
    {
        return $this->launcher->isSeenRunning($this->actorId, [$this->processId, ...$segmentIds]);
    }

    /**
     * Stops the process with all it started; false when the machine could not.
     */
    public function stop(): bool
    {
        return $this->launcher->stop($this->actorId, $this->processId);
    }

    /**
     * Stops the segments of the process, for one its driver moved to the background.
     *
     * @param  list<string>  $segmentIds
     * @return void
     */
    public function stopSegments(array $segmentIds): void
    {
        $this->launcher->stopSegments($this->actorId, $this->processId, $segmentIds);
    }
}
