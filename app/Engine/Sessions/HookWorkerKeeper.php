<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use App\Engine\Background\Contracts\BackgroundWork;
use App\Engine\Machine\MachineReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Container\Attributes\Config;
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
    private const array POOL_COMMAND = ['php', '-d', 'opcache.file_cache=', '.docker/app/hook-workers.php'];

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
     * The supervisor whose workers share an opcode cache.
     *
     * @var Option<InvokedProcess|FakeInvokedProcess>
     */
    private Option $pool;

    public function __construct(
        private readonly Factory $processes,
        private readonly MachineReader $machine,
        #[Config('journal.hooks.workers')]
        private readonly int $workerCount = 0,
    ) {
        $this->pool = new None();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function run(): void
    {
        if ($this->pool->filter(self::isRunning(...))->isDefined()) {
            return;
        }

        $command = [...self::POOL_COMMAND, (string) $this->wantedWorkers()];
        $process = $this->processes->newPendingProcess()->forever()->start($command);

        $this->pool = new Some($process);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stop(): void
    {
        foreach ($this->pool->filter(self::isRunning(...)) as $pool) {
            $pool->stop(self::GRACE_SECONDS);
        }

        $this->pool = new None();
    }

    /**
     * How many workers this machine has room for.
     */
    private function wantedWorkers(): int
    {
        if ($this->workerCount > 0) {
            return min(max($this->workerCount, self::WORKERS_MINIMUM), self::WORKERS_LIMIT);
        }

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
