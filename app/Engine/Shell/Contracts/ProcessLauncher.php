<?php

declare(strict_types=1);

namespace App\Engine\Shell\Contracts;

use App\Engine\Options\Option;
use App\Engine\Shell\Data\UsedMemoryData;
use App\Engine\Shell\ProcessStartOptions;

/**
 * Starts, reads and stops the processes that run in an agent's container beside its turns.
 */
interface ProcessLauncher
{
    /**
     * Why no process can start for the actor now, such as a container that is not running; none when one can.
     *
     * @param  string  $actorId
     * @return Option<string>
     */
    public function refusalFor(string $actorId): Option;

    /**
     * Starts the process in the agent's container, and gives whether the container was there to start it.
     */
    public function start(ProcessStartOptions $start): bool;

    /**
     * Whether the machine of the process got its start, or has it waiting, so that it runs without another one.
     */
    public function isHandedOver(string $actorId, string $processId): bool;

    /**
     * The end of what the process printed so far; none when it printed nothing.
     *
     * @param  string  $actorId
     * @param  string  $processId
     * @return Option<string>
     */
    public function outputOf(string $actorId, string $processId): Option;

    /**
     * When the process last printed something, as a Unix timestamp; none when it printed nothing.
     *
     * @param  string  $actorId
     * @param  string  $processId
     * @return Option<int>
     */
    public function lastPrintedAt(string $actorId, string $processId): Option;

    /**
     * The processor seconds the process used until a moment ago; none when that is not known here, as of a process at a
     * terminal, whose waiter reports them.
     *
     * @param  string  $actorId
     * @param  string  $processId
     * @return Option<float>
     */
    public function usedSecondsOf(string $actorId, string $processId): Option;

    /**
     * The most memory all programs of the process held together until a moment ago; none when nothing measured it.
     *
     * @param  string  $actorId
     * @param  string  $processId
     * @return Option<UsedMemoryData>
     */
    public function usedMemoryOf(string $actorId, string $processId): Option;

    /**
     * Ends the process with everything it started, also in the containers it reached, and gives whether it is certain
     * to have ended. When it is not, the process reports its end itself once nothing of it runs any more.
     */
    public function stop(string $actorId, string $processId): bool;

    /**
     * Ends the segments of the shell line that is the process, each with everything it started and with the shell of
     * its line.
     *
     * @param  string  $actorId
     * @param  string  $processId
     * @param  list<string>  $segmentIds
     */
    public function stopSegments(string $actorId, string $processId, array $segmentIds): void;

    /**
     * The code of a process, or of a segment that was stopped, that ended without its report reaching the journal; none
     * while it may still run.
     *
     * @param  string  $actorId
     * @param  string  $processId
     * @return Option<int>
     */
    public function unreportedEndOf(string $actorId, string $processId): Option;

    /**
     * Whether one of these processes or segments was still seen running after its stop.
     *
     * @param  string  $actorId
     * @param  list<string>  $ids
     * @return bool
     */
    public function isSeenRunning(string $actorId, array $ids): bool;
}
