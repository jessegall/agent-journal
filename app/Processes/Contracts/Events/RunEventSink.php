<?php

declare(strict_types=1);

namespace App\Processes\Contracts\Events;

use App\Processes\Dtos\SegmentEnd;
use App\Processes\Dtos\SegmentKey;
use App\Processes\Enums\OutputStream;

/**
 * Where a supervisor reports what happens in its run: on the server they become
 * records at once; on the host they are spooled and sent over the signed event channel. A child's printed text is
 * only ever output, never one of these events.
 */
interface RunEventSink
{
    /**
     * The segment waits for its turn to start.
     */
    public function queued(SegmentKey $segment): void;

    /**
     * The segment's process started on the host under the process id.
     */
    public function started(SegmentKey $segment, int $pid, string $host): void;

    /**
     * The segment started inside a process that already runs on the host, so it has no process of its own.
     */
    public function startedInside(SegmentKey $segment, string $host): void;

    /**
     * The segment wrote these bytes on the stream.
     */
    public function output(SegmentKey $segment, OutputStream $stream, string $bytes): void;

    /**
     * The segment ended as the end says, with all its output read when drained.
     */
    public function ended(SegmentKey $segment, SegmentEnd $end, bool $isDrained): void;

    /**
     * The segment never started, because the result of an earlier segment decided against it.
     */
    public function skipped(SegmentKey $segment, string $controllingResult): void;

    /**
     * The segment's process could not be started, for the reason given.
     */
    public function spawnFailed(SegmentKey $segment, string $reason): void;

    /**
     * The segment was stopped before it ended, for the reason given.
     */
    public function stopped(SegmentKey $segment, string $reason): void;

    /**
     * The segment's process was lost, so how it ended is unknown.
     */
    public function lost(SegmentKey $segment): void;

    /**
     * The whole run was stopped, for the reason given.
     */
    public function runStopped(string $reason): void;

    /**
     * The run's root plan ended with this status: the attempt's one logical result, never one segment's exit.
     */
    public function runFinished(int $rootStatus): void;

    /**
     * Why the segment may not start any more because a rule, binding or policy it was admitted under changed, or an
     * empty text while its admission is still current.
     */
    public function staleReason(SegmentKey $segment): string;
}
