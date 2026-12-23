<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Ulid;

/**
 * Writes a line in the system log for each command that was over while something of it still ran: which one, how old it
 * was and whose.
 */
final readonly class SweptCommandLog
{
    public function __construct(
        private ShellSegmentReader $segments,
        private ProcessReader $processes,
        private ActorNameReader $names,
        private LoggerInterface $log,
    ) {}

    /**
     * Writes the lines of the commands whose programs were ended.
     *
     * @param  list<string>  $commandIds
     */
    public function record(array $commandIds): void
    {
        foreach ($commandIds as $commandId) {
            $minutes = (int) now()->diffInMinutes(Ulid::fromString($commandId)->getDateTime(), absolute: true);
            $agent = $this->segments->actorOf($commandId)->map($this->names->nameOf(...))->getOrElse('an agent');

            $text = $this->segments->segment($commandId)
                ->map(static fn (ShellSegmentTime $segment): string => $segment->text)
                ->orElse($this->processes->commandOf($commandId))
                ->getOrElse('');

            $this->log->warning("Ended what a command of {$agent} left running, {$minutes} minutes after it started.", [
                'command' => $text,
                'id' => $commandId,
            ]);
        }
    }
}
