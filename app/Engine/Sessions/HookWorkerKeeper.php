<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Background\Contracts\BackgroundWork;
use App\Engine\Machine\MachineReader;
use App\Engine\Settings\StoredSettingValues;
use App\Engine\States\ToolCardReader;
use Illuminate\Process\Factory;
use Illuminate\Process\FakeInvokedProcess;
use Illuminate\Process\InvokedProcess;
use Override;

/**
 * Keeps the workers that handle waiting hooks running while the journal prepares what agents may use next, for three
 * quarters of the processors of the machine.
 */
final class HookWorkerKeeper implements BackgroundWork
{
    /**
     * The command of a worker, which goes on until it is stopped.
     */
    private const array WORKER_COMMAND = ['php', 'artisan', 'journal:handle-hook-events'];

    /**
     * The fewest and the most workers.
     */
    private const int WORKERS_MINIMUM = 2;

    private const int WORKERS_LIMIT = 16;

    /**
     * How many workers there are for each processor: the hooks around tools take nearly none of the app then.
     */
    private const float WORKERS_PER_PROCESSOR = 0.75;

    /**
     * How many seconds a worker that is stopped gets to finish the hooks it handles.
     */
    private const int GRACE_SECONDS = 5;

    /**
     * The workers started that may still run.
     *
     * @var list<InvokedProcess|FakeInvokedProcess>
     */
    private array $workers = [];

    public function __construct(
        private readonly Factory $processes,
        private readonly StoredSettingValues $chosen,
        private readonly ToolCardReader $cards,
        private readonly MachineReader $machine,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(): void
    {
        // The setting may have changed since the last round.
        $this->chosen->forget();

        if (! $this->cards->isKept()) {
            $this->stop();

            return;
        }

        $this->startMissingWorkers();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(): void
    {
        foreach ($this->workers as $worker) {
            $worker->signal(SIGTERM);
        }

        foreach ($this->workers as $worker) {
            $worker->stop(self::GRACE_SECONDS);
        }

        $this->workers = [];
    }

    /**
     * Starts a worker for each one that is missing or ended.
     */
    private function startMissingWorkers(): void
    {
        $this->workers = array_values(array_filter($this->workers, self::isRunning(...)));

        for ($missing = $this->wantedWorkers() - count($this->workers); $missing > 0; $missing--) {
            $this->workers[] = $this->processes->newPendingProcess()->forever()->start(self::WORKER_COMMAND);
        }
    }

    /**
     * How many workers this machine has room for.
     */
    private function wantedWorkers(): int
    {
        $wanted = $this->machine->cores()
            ->map(static fn (int $cores): int => (int) ($cores * self::WORKERS_PER_PROCESSOR))
            ->getOrElse(self::WORKERS_MINIMUM);

        return min(max($wanted, self::WORKERS_MINIMUM), self::WORKERS_LIMIT);
    }

    /**
     * Whether the worker did not end yet.
     */
    private static function isRunning(InvokedProcess|FakeInvokedProcess $worker): bool
    {
        return $worker->running();
    }
}
