<?php

declare(strict_types=1);

namespace App\Engine\Shell;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\DriverRegistry;
use App\Engine\Shell\Commands\FinishProcess\FinishProcessCommand;
use App\Engine\Shell\Data\FinishProcessData;
use App\Engine\Shell\Models\Process;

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

    public function __construct(private DriverRegistry $drivers, private CommandBus $commands) {}

    /**
     * Finishes each process that ended, with its code and what it printed.
     */
    public function __invoke(): void
    {
        $running = Process::query()
            ->runningInBackground()
            ->where('updated_at', '<', now()->subSeconds(self::REPORT_SECONDS))
            ->oldest('id')
            ->limit(self::ROUND_LIMIT)
            ->get();

        foreach ($running as $process) {
            $launcher = $this->drivers->processLauncherFor($process->driver);

            foreach ($launcher->unreportedEndOf($process->actor_id, $process->id) as $code) {
                $data = FinishProcessData::new($code, $launcher->outputOf($process->actor_id, $process->id));

                $this->commands->dispatch(new FinishProcessCommand($process->id, $data));
            }
        }
    }
}
