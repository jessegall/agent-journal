<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\Contracts\ProcessReader;
use App\Engine\Shell\Contracts\ShellSegmentReader;
use App\Engine\Shell\Segments\Dto\ShellSegmentTime;
use Illuminate\Contracts\Cache\Repository;
use Psr\Log\LoggerInterface;
use Symfony\Component\Uid\Ulid;

/**
 * Writes a line in the system log for each command that was over while something of it still ran: which one, how old it
 * was and whose. The containers of an agent that is over get one too, as does a command without an owner.
 */
final readonly class SweptCommandLog
{
    public function __construct(
        private ShellSegmentReader $segments,
        private ProcessReader $processes,
        private ActorNameReader $names,
        private Repository $cache,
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

    /**
     * Writes a line for each command without an owner, once a day, as nothing ends what runs of it.
     *
     * @param  list<string>  $commandIds
     */
    public function recordUnowned(array $commandIds): void
    {
        foreach ($commandIds as $commandId) {
            if (! $this->cache->add("unowned-command:{$commandId}", true, now()->addDay())) {
                continue;
            }

            $hours = (int) now()->diffInHours(Ulid::fromString($commandId)->getDateTime(), absolute: true);

            $this->log->warning("Something runs for {$hours} hours of a command the journal does not know.", [
                'id' => $commandId,
            ]);
        }
    }

    /**
     * Writes which containers of an agent that is over were stopped, and which were removed with its copy.
     *
     * @param  string  $runId
     * @param  list<string>  $stopped
     * @param  list<string>  $removed
     */
    public function recordContainers(string $runId, array $stopped, array $removed): void
    {
        $run = DriverRun::query()->whereKey($runId)->option();
        $agent = $run->map(fn (DriverRun $known): string => $this->names->nameOf($known->actor_id))
            ->getOrElse('an agent');

        $this->log->warning("Cleared the containers of {$agent}, which is over.", [
            'stopped' => $stopped,
            'removed' => $removed,
            'run' => $runId,
        ]);
    }
}
