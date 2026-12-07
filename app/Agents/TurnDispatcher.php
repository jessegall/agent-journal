<?php

declare(strict_types=1);

namespace App\Agents;

use App\Agents\Commands\ClaimTurnDispatch\ClaimTurnDispatchCommand;
use App\Agents\Commands\ReleaseTurnDispatchClaims\ReleaseTurnDispatchClaimsCommand;
use App\Agents\Data\TurnDispatchClaim;
use App\Bus\Contracts\JournalCommandDispatcher;
use App\Bus\Enums\CommandEntry;
use App\Support\Time\Contracts\MonotonicClock;
use App\Support\Time\Contracts\Sleeper;
use App\Support\WorkerHeartbeat;
use Illuminate\Contracts\Process\InvokedProcess;
use Illuminate\Process\Factory;
use PhpOption\None;
use PhpOption\Option;
use Psr\Log\LoggerInterface;
use Throwable;

/**
 * The dispatcher: takes each turn as soon as it is due and starts it in a process of its own, so no turn waits on
 * Docker or on another turn. Stopped, it takes no more and ends once the turns in hand are started.
 */
final class TurnDispatcher
{
    private bool $isStopping = false;

    /**
     * @var array<string, InvokedProcess>
     */
    private array $children = [];

    /**
     * When each child must have ended, on the monotonic clock, by its request.
     *
     * @var array<string, int>
     */
    private array $deadlines = [];

    public function __construct(
        private readonly JournalCommandDispatcher $commands,
        private readonly Factory $processes,
        private readonly LoggerInterface $log,
        private readonly Sleeper $sleeper,
        private readonly MonotonicClock $clock,
        private readonly TurnDispatchConfiguration $settings,
        private readonly WorkerHeartbeat $heartbeat,
    ) {}

    /**
     * Takes no more turns; the loop ends once the ones in hand are started.
     */
    public function stop(): void
    {
        $this->isStopping = true;
    }

    /**
     * Takes back every turn a dispatcher that was killed held, then starts each turn as soon as it is due until
     * stopped.
     */
    public function run(): void
    {
        $this->commands->runAsJournal(
            CommandEntry::DriverWorker,
            'turn dispatch claims release',
            new ReleaseTurnDispatchClaimsCommand($this->settings->mostStarting()),
        );

        while (! $this->isStopping || $this->children !== []) {
            $this->heartbeat->record();
            $this->reapChildren();

            if (! $this->startNextDue()) {
                $this->sleeper->sleep($this->settings->restNanoseconds());
            }
        }
    }

    /**
     * Starts the next due turn in a child, and answers whether there was one.
     */
    private function startNextDue(): bool
    {
        if ($this->hasNoTurnStartCapacity()) {
            return false;
        }

        $claimed = $this->claimNextDue();

        if ($claimed->isEmpty()) {
            return false;
        }

        $claim = $claimed->get();

        $command = [
            PHP_BINARY,
            base_path('artisan'),
            'agents:dispatch-turn',
            $claim->id,
            $claim->claim,
        ];

        $this->deadlines[$claim->id] = $this->clock->nanoseconds() + $this->settings->startLimitNanoseconds();

        $this->children[$claim->id] = $this->processes->newPendingProcess()
            ->path(base_path())
            ->quietly()
            ->start($command);

        return true;
    }

    /**
     * @return Option<TurnDispatchClaim>
     */
    private function claimNextDue(): Option
    {
        try {
            return $this->commands->runAsJournal(
                CommandEntry::DriverWorker,
                'turn dispatch claim',
                new ClaimTurnDispatchCommand(),
            );
        } catch (Throwable $failure) {
            report($failure);

            return None::create();
        }
    }

    /**
     * Lets go of every child that ended, logging one that failed; a child still running is left to run.
     */
    private function reapChildren(): void
    {
        foreach ($this->children as $requestId => $child) {
            if ($this->isPastItsTime($requestId)) {
                $child->signal(SIGKILL);
                $this->log->error('Turn dispatch took too long and was killed', ['request' => $requestId]);
                $this->forget($requestId);

                continue;
            }

            if ($child->running()) {
                continue;
            }

            $result = $child->wait();

            if ($result->failed()) {
                $this->log->error('Turn dispatch failed', ['request' => $requestId, 'exit' => $result->exitCode()]);
            }

            $this->forget($requestId);
        }
    }

    private function isPastItsTime(string $requestId): bool
    {
        return $this->clock->nanoseconds() > $this->deadlines[$requestId];
    }

    private function forget(string $requestId): void
    {
        unset($this->children[$requestId], $this->deadlines[$requestId]);
    }

    private function hasNoTurnStartCapacity(): bool
    {
        return $this->isStopping || count($this->children) >= $this->settings->mostStarting();
    }
}
