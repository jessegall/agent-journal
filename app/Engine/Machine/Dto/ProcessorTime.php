<?php

declare(strict_types=1);

namespace App\Engine\Machine\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * What the processors of the machine did since it started, in the ticks the system counts: all of them, and those in
 * which they had nothing to do.
 */
final class ProcessorTime extends JournalDto
{
    public function __construct(public readonly int $total, public readonly int $idle) {}

    /**
     * The times on the first line of the system's file: user, nice, system, idle, waiting for a disk, and the rest up to
     * what other machines took; none for another line.
     *
     * @param  string  $line
     * @return Option<self>
     */
    public static function ofLine(string $line): Option
    {
        if (preg_match('/^cpu\s+(\d+(?: \d+){7})/', $line, $found) !== 1) {
            return new None();
        }

        $ticks = array_map(intval(...), explode(' ', $found[1]));

        return new Some(new self(array_sum($ticks), $ticks[3] + $ticks[4]));
    }

    /**
     * How busy the processors were since the previous times, in percent; none when no time passed.
     *
     * @param  self  $previous
     * @return Option<float>
     */
    public function busyPercentSince(self $previous): Option
    {
        $total = $this->total - $previous->total;
        $idle = $this->idle - $previous->idle;

        return Option::when($total > 0, static fn (): float => 100 * ($total - $idle) / $total);
    }
}
