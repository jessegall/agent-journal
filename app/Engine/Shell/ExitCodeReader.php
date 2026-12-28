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
        if ($reported !== 0) {
            return $reported;
        }

        $callId = $this->segments->segment($segmentId)
            ->map(static fn (ShellSegmentTime $segment): string => $segment->callId)
            ->getOrElse($segmentId);

        return self::codeIn($this->isStopRequested($callId), $reported);
    }

    /**
     * The code a segment ended with, given whether its command was asked to stop and the code its program reported.
     */
    public static function codeIn(bool $isStopRequested, int $reported): int
    {
        if ($isStopRequested && $reported === 0) {
            return self::STOPPED;
        }

        return $reported;
    }

    /**
     * Whether the command of the tool call was stopped, or is to stop.
     */
    public function isStopRequested(string $callId): bool
    {
        return Process::query()->stoppingOrStoppedInCall($callId)->exists();
    }
}
