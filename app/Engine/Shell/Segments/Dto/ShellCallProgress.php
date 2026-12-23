<?php

declare(strict_types=1);

namespace App\Engine\Shell\Segments\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Carbon\CarbonInterface;

/**
 * The wrapped segments of one shell tool call, as far as they are still kept; none for a line that was not wrapped.
 */
final class ShellCallProgress extends JournalDto
{
    /**
     * @param  list<ShellSegmentTime>  $segments
     */
    public function __construct(public readonly array $segments) {}

    /**
     * Whether a segment of the call runs.
     */
    public function isRunning(): bool
    {
        return array_any($this->segments, static fn (ShellSegmentTime $segment): bool => $segment->isRunning());
    }

    /**
     * Whether the call has run and nothing of it runs any more; not known, so false, for a line that was not wrapped.
     */
    public function hasEnded(): bool
    {
        return ! $this->isRunning() && $this->lastStopped()->isDefined();
    }

    /**
     * Whether the call has run and its last segment stopped before the moment.
     */
    public function hasStoppedBefore(CarbonInterface $moment): bool
    {
        return ! $this->isRunning() && $this->lastStopped()
            ->flatMap(static fn (ShellSegmentTime $segment): Option => $segment->stoppedAt)
            ->filter(static fn (float $at): bool => $at <= $moment->getTimestamp())
            ->isDefined();
    }

    /**
     * The code the segment that stopped last ended with; none while no segment stopped.
     *
     * @return Option<int>
     */
    public function lastExitCode(): Option
    {
        return $this->lastStopped()->flatMap(static fn (ShellSegmentTime $segment): Option => $segment->exitCode);
    }

    /**
     * The ids of the segments.
     *
     * @return list<string>
     */
    public function ids(): array
    {
        return array_map(static fn (ShellSegmentTime $segment): string => $segment->id, $this->segments);
    }

    /**
     * The segments that run.
     *
     * @return list<ShellSegmentTime>
     */
    public function running(): array
    {
        $running = array_filter(
            $this->segments,
            static fn (ShellSegmentTime $segment): bool => $segment->isRunning(),
        );

        return array_values($running);
    }

    /**
     * The segment that stopped last; none while no segment stopped.
     *
     * @return Option<ShellSegmentTime>
     */
    private function lastStopped(): Option
    {
        $stopped = array_filter(
            $this->segments,
            static fn (ShellSegmentTime $segment): bool => $segment->stoppedAt->isDefined(),
        );

        usort($stopped, self::compareStops(...));

        return Option::fromValue(array_last($stopped));
    }

    /**
     * Orders two segments by when they stopped, the earliest first.
     */
    private static function compareStops(ShellSegmentTime $one, ShellSegmentTime $other): int
    {
        return $one->stoppedAt->get() <=> $other->stoppedAt->get();
    }
}
