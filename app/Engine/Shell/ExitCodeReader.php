<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Models\Process;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;

/**
 * Reads the exit code a command counts with. A program may end with 0 when it is stopped, as the client of Docker does,
 * and a stopped command never counts as one that ended well.
 */
final readonly class ExitCodeReader
{
    /**
     * The exit code of a command that was stopped.
     */
    public const int STOPPED = 143;

    public function __construct(private ShellSegmentReader $segments) {}

    /**
     * The code the segment ended with, given the one its program reported.
     */
    public function codeOf(string $segmentId, int $reported): int
    {
        if ($reported !== 0 || ! $this->isStopRequested($segmentId)) {
            return $reported;
        }

        return self::STOPPED;
    }

    /**
     * Whether the command the segment belongs to was stopped, or is to stop.
     */
    private function isStopRequested(string $segmentId): bool
    {
        $callId = $this->segments->segment($segmentId)
            ->map(static fn (ShellSegmentTime $segment): string => $segment->callId)
            ->getOrElse($segmentId);

        return Process::query()->stoppingOrStoppedInCall($callId)->exists();
    }
}
