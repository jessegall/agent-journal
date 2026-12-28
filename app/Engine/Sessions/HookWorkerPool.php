<?php

declare(strict_types=1);

namespace App\Engine\Sessions;

use Closure;
use RuntimeException;

/**
 * Keeps the hook workers in one PHP process family so they share the opcode cache.
 */
final class HookWorkerPool
{
    private const array SIGNALS = [SIGTERM, SIGINT, SIGCHLD, SIGALRM];

    private const int STOP_SECONDS = 4;

    /**
     * @var array<int, int> Worker place by process ID.
     */
    private array $places = [];

    /**
     * Keeps one process per share until it receives a stop signal.
     *
     * @param  int  $workers
     * @param  Closure(int): never  $work
     */
    public function run(int $workers, Closure $work): void
    {
        if (! pcntl_sigprocmask(SIG_BLOCK, self::SIGNALS, $previous)) {
            throw new RuntimeException('Could not prepare signals for hook workers.');
        }

        try {
            for ($place = 0; $place < $workers; $place++) {
                $this->start($place, $work, $previous);
            }

            while (pcntl_sigwaitinfo(self::SIGNALS) === SIGCHLD) {
                $ended = $this->endedPlaces();

                if ($ended !== [] && pcntl_sigtimedwait([SIGTERM, SIGINT], $signal, 1) > 0) {
                    break;
                }

                foreach ($ended as $place) {
                    $this->start($place, $work, $previous);
                }
            }
        } finally {
            $this->stop();

            pcntl_sigprocmask(SIG_SETMASK, $previous);
        }
    }

    /**
     * Starts a worker with the caller's signal mask and without a booted Laravel application.
     *
     * @param  int  $place
     * @param  Closure(int): never  $work
     * @param  list<int>  $mask
     */
    private function start(int $place, Closure $work, array $mask): void
    {
        $pid = pcntl_fork();

        if ($pid < 0) {
            throw new RuntimeException('Could not fork a hook worker.');
        }

        if ($pid === 0) {
            $this->places = [];

            pcntl_sigprocmask(SIG_SETMASK, $mask);

            $work($place);
        }

        $this->places[$pid] = $place;
    }

    /**
     * Reaps exited workers and returns their shares so those shares can continue.
     *
     * @return list<int>
     */
    private function endedPlaces(): array
    {
        $ended = [];

        while (($pid = pcntl_waitpid(-1, $status, WNOHANG)) > 0) {
            $ended[] = $this->places[$pid];

            unset($this->places[$pid]);
        }

        return $ended;
    }

    /**
     * Lets workers finish their current round and ends any that exceed the stop deadline.
     */
    private function stop(): void
    {
        foreach (array_keys($this->places) as $pid) {
            posix_kill($pid, SIGTERM);
        }

        pcntl_alarm(self::STOP_SECONDS);

        while ($this->places !== [] && pcntl_sigwaitinfo([SIGCHLD, SIGALRM]) === SIGCHLD) {
            $this->endedPlaces();
        }

        pcntl_alarm(0);

        foreach (array_keys($this->places) as $pid) {
            posix_kill($pid, SIGKILL);

            pcntl_waitpid($pid, $status);
        }

        $this->places = [];
    }
}
