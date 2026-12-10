<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Processes\Execution\SpawnedProcess;
use App\Deprecated\Sharing\Exceptions\GatewayRunStale;
use App\Deprecated\Sharing\Support\SharingSupervisor;
use App\Deprecated\Sharing\Support\SupervisorTimer;
use Illuminate\Console\Command;
use Illuminate\Container\Attributes\Config;

/**
 * The share service's first process: it starts the loopback share listener, takes the gateways over with a new run and
 * reopens what live shares need, then carries out gateway operations, checks health, expires shares and prunes the
 * audit. A dead listener or a lost run ends it with a failure, so it restarts.
 *
 * @deprecated
 */
final class SuperviseSharingCommand extends Command
{
    private const int LISTENER_GRACE_SECONDS = 10;

    protected $signature = 'sharing:supervise';

    protected $description = 'Run the sharing supervisor: the share-only listener, gateway operations and timers';

    private bool $isStopping = false;

    public function handle(
        SharingSupervisor $supervisor,
        #[Config('journal.sharing.listener.host')]
        string $host,
        #[Config('journal.sharing.listener.port')]
        int $port,
        #[Config('journal.sharing.timers.health_seconds')]
        int $healthSeconds,
        #[Config('journal.sharing.timers.expiry_seconds')]
        int $expirySeconds,
        #[Config('journal.sharing.timers.audit_prune_seconds')]
        int $auditPruneSeconds,
    ): int {
        $listener = $this->startListener($host, $port);

        if ($this->isListenerText($listener)) {
            $this->error("The share-only listener could not start: {$listener}");

            return self::FAILURE;
        }

        $this->beginSupervision($supervisor, $host, $port);

        $timers = [
            new SupervisorTimer($healthSeconds, $supervisor->probeHealth(...)),
            new SupervisorTimer($expirySeconds, $supervisor->expire(...)),
            new SupervisorTimer($auditPruneSeconds, $supervisor->pruneAudit(...)),
        ];

        $healthy = $this->serve($listener, $supervisor, $timers);

        return $this->finish($listener, $supervisor, $healthy);
    }

    /**
     * Carries out every waiting gateway operation; false when another run took the gateways over.
     */
    private function workAll(SharingSupervisor $supervisor): bool
    {
        try {
            while ($supervisor->work()) {
                continue;
            }
        } catch (GatewayRunStale $taken) {
            $this->error($taken->getMessage());

            return false;
        }

        return true;
    }

    /**
     * The listener's environment: this process's own, so it reaches the same database and cache.
     *
     * @return array<string, string>
     */
    private function listenerEnvironment(): array
    {
        return getenv();
    }

    private function listenForStop(): void
    {
        pcntl_async_signals(true);
        pcntl_signal(SIGTERM, fn () => $this->isStopping = true);
        pcntl_signal(SIGINT, fn () => $this->isStopping = true);
    }

    /** @param list<SupervisorTimer> $timers */
    private function serve(SpawnedProcess $listener, SharingSupervisor $supervisor, array $timers): bool
    {
        $healthy = true;

        while (! $this->isStopping && $healthy) {
            $healthy = ! $listener->hasEnded() && $this->workAll($supervisor);
            $now = time();

            foreach ($timers as $timer) {
                $timer->runIfDue($now);
            }

            sleep(1);
        }

        return $healthy;
    }

    private function finish(SpawnedProcess $listener, SharingSupervisor $supervisor, bool $isHealthy): int
    {
        $supervisor->stopAll();
        $stopped = $listener->stopGroup(self::LISTENER_GRACE_SECONDS);

        if ($this->hasHealthyStoppedGateway($isHealthy, $stopped)) {
            return self::SUCCESS;
        }

        return self::FAILURE;
    }

    private function startListener(string $host, int $port): SpawnedProcess|string
    {
        return SpawnedProcess::start(
            [PHP_BINARY, '-q', '-S', "{$host}:{$port}", base_path('bootstrap/sharing-server.php')],
            [0 => ['file', '/dev/null', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            base_path(),
            $this->listenerEnvironment(),
        );
    }

    private function beginSupervision(SharingSupervisor $supervisor, string $host, int $port): void
    {
        $this->listenForStop();
        $supervisor->begin();
        $this->info("Sharing supervisor run {$supervisor->runId} on {$host}:{$port}.");
    }

    /** @phpstan-assert-if-true string $listener */
    private function isListenerText(SpawnedProcess|string $listener): bool
    {
        return is_string($listener);
    }

    private function hasHealthyStoppedGateway(bool $isHealthy, bool $hasStopped): bool
    {
        return $isHealthy && $hasStopped;
    }
}
