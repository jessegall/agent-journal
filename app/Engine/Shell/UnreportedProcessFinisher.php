<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;
use Illuminate\Contracts\Cache\Repository;

/**
 * Finishes the processes agents started whose end never reached the journal, such as while the signals were away, so none
 * counts as running for good.
 */
final readonly class UnreportedProcessFinisher
{
    /**
     * How many processes one round looks at, the oldest first.
     */
    private const int ROUND_LIMIT = 200;

    /**
     * The seconds the report of an end may take before the process is looked at.
     */
    private const int REPORT_SECONDS = 30;

    /**
     * The cache key of the last process the previous round looked at.
     */
    private const string CURSOR_KEY = 'unreported-processes:cursor';

    public function __construct(
        private DriverRegistry $drivers,
        private CommandBus $commands,
        private Repository $cache,
    ) {}

    /**
     * Finishes each process that ended, with its code and what it printed.
     */
    public function __invoke(): void
    {
        // Each round goes on after the last process the round before looked at, so processes that never end cannot keep
        // newer ones from being looked at; past the newest it starts over.
        $after = (string) $this->cache->get(self::CURSOR_KEY, '');
        $since = now()->subSeconds(self::REPORT_SECONDS);

        $running = Process::query()
            ->runningInBackground()
            ->unchangedSince($since)
            ->inIdOrderAfter($after)
            ->limit(self::ROUND_LIMIT)
            ->get();

        $this->cache->forever(self::CURSOR_KEY, $running->count() < self::ROUND_LIMIT
            ? ''
            : (string) $running->last()?->id);

        foreach ($running as $process) {
            $launcher = $this->drivers->processLauncherFor($process->processDriver());

            foreach ($launcher->unreportedEndOf($process->machineActorId(), $process->id) as $code) {
                $data = FinishProcessData::new($code, $launcher->outputOf($process->machineActorId(), $process->id));

                $this->commands->dispatch(new FinishProcessCommand($process->id, $data));
            }
        }
    }
}
