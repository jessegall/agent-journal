<?php

declare(strict_types=1);

namespace App\Pipes\Supervision;

use App\Bus\Contracts\Pipe;
use App\Processes\Contracts\SpawnablePart;
use App\Processes\Execution\QueuedPart;
use App\Processes\Execution\SpawnedPart;
use App\Processes\Execution\SpawnedProcess;

/**
 * Starts the next part to spawn after its intent is stored: a single part, or the next command of a pipeline. A part
 * whose admission went stale is skipped, and one that cannot start is recorded as failed to spawn; either is refused
 * with its reason.
 */
final readonly class SpawnPart implements Pipe
{
    /**
     * The container executor's socket, set when the run is supervised for a session in its own container.
     */
    public const string EXECUTOR_VARIABLE = 'JOURNAL_EXECUTOR_SOCKET';

    /**
     * The runner whose exec-part relays a part to that executor: the one that started the supervisor.
     */
    public const string RELAY_VARIABLE = 'JOURNAL_EXECUTOR_RELAY';

    public function handle(SpawnablePart $toSpawn): object
    {
        $queued = $toSpawn->nextSpawnable();
        $events = $queued->state->events;

        if ($queued->isStale()) {
            $events->skipped($queued->part, $queued->staleReason());

            return $toSpawn->refused($queued->staleReason());
        }

        $process = SpawnedProcess::start(
            ...$this->placed($queued),
            environment: $queued->environment(),
        );

        if (is_string($process)) {
            $events->spawnFailed($queued->part, $process);

            return $toSpawn->refused($process);
        }

        $events->started($queued->part, $process->pid, gethostname() ?: 'unknown');

        return $toSpawn->spawned(new SpawnedPart($queued, $process, $this->runsInExecutor()));
    }

    /**
     * Where the part runs: here as it is, or through the runner's relay to its session container's executor, with
     * only the variables its line set and its file redirects opened in the container, not on this machine.
     *
     * @return array{argv: list<string>, folder: string, descriptors: array<int, array<int, string|int>>}
     */
    private function placed(QueuedPart $queued): array
    {
        $socket = getenv(self::EXECUTOR_VARIABLE);
        $relay = getenv(self::RELAY_VARIABLE);
        $folder = $queued->context->workingFolder;

        if ($socket === false || $relay === false) {
            return [
                'argv' => $queued->argv(),
                'folder' => $folder,
                'descriptors' => $queued->descriptors(),
            ];
        }

        $redirects = [];

        foreach ($queued->containedRedirects() as $redirect) {
            $redirects = [
                ...$redirects,
                '--redirect',
                $redirect,
            ];
        }

        return [
            'argv' => [
                $relay,
                'exec-part',
                '--socket',
                $socket,
                '--cwd',
                $folder,
                ...$this->lineVariables($queued->environment()),
                ...$redirects,
                '--',
                ...$queued->argv(),
            ],
            'folder' => '/',
            'descriptors' => $queued->containedDescriptors(),
        ];
    }

    /**
     * Whether the supervisor relays its parts to a session container's executor, as its environment names one.
     */
    private function runsInExecutor(): bool
    {
        return getenv(self::EXECUTOR_VARIABLE) !== false && getenv(self::RELAY_VARIABLE) !== false;
    }

    /**
     * The --env flags of each variable whose value the line set, not the one the supervisor started with.
     *
     * @param  array<string, string>  $environment
     * @return list<string>
     */
    private function lineVariables(array $environment): array
    {
        $flags = [];

        foreach (array_diff_assoc($environment, getenv()) as $name => $value) {
            $flags = [
                ...$flags,
                '--env',
                "{$name}={$value}",
            ];
        }

        return $flags;
    }
}
