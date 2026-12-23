<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Shell\Dto\QueueSlotHolder;
use App\Engine\Shell\Models\Process;

/**
 * Reads which processes run in the slots that the others wait for.
 */
final readonly class QueueSlotReader
{
    /**
     * How many of them are named, the oldest first.
     */
    private const int HOLDERS_LIMIT = 10;

    public function __construct(private ActorNameReader $names) {}

    /**
     * What runs in the slots now, the one that runs longest first.
     *
     * @return list<QueueSlotHolder>
     */
    public function holders(): array
    {
        $running = Process::query()->usingQueueSlot()
            ->oldest('started_at')
            ->limit(self::HOLDERS_LIMIT)
            ->get(['id', 'actor_id', 'name', 'command', 'number', 'started_at']);

        $names = $this->names->namesOfOwners($running);

        return $running->map(static fn (Process $process): QueueSlotHolder => new QueueSlotHolder(
            $names[$process->actor_id],
            $process->shownName(),
            $process->number->get(),
            $process->minutesRunning(),
        ))->values()->all();
    }
}
