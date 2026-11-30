<?php

declare(strict_types=1);

namespace App\Pipes\Supervision;

use App\Bus\Contracts\Pipe;
use App\Processes\Contracts\SpawnablePart;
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
            ...$this->placed($queued->argv(), $queued->context->workingFolder, $queued->environment()),
            descriptors: $queued->descriptors(),
            environment: $queued->environment(),
        );

        if (is_string($process)) {
            $events->spawnFailed($queued->part, $process);

            return $toSpawn->refused($process);
        }

        $events->started($queued->part, $process->pid, gethostname() ?: 'unknown');

        return $toSpawn->spawned(new SpawnedPart($queued, $process));
    }

    /**
     * Where the part runs: here as it is, or, for a session in its own container, through the runner's relay to the
     * container's executor, which runs the argv in the workspace folder as the tools user.
     *
     * The container's part takes only the variables its own line set or changed: the supervisor's own stay here.
     *
     * @param  list<string>  $argv
     * @param  array<string, string>  $environment
     * @return array{argv: list<string>, folder: string}
     */
    private function placed(array $argv, string $folder, array $environment): array
    {
        $socket = getenv(self::EXECUTOR_VARIABLE);
        $relay = getenv(self::RELAY_VARIABLE);

        if ($socket === false || $relay === false) {
            return [
                'argv' => $argv,
                'folder' => $folder,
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
                ...$this->lineVariables($environment),
                '--',
                ...$argv,
            ],
            'folder' => '/',
        ];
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
            $flags = [...$flags, '--env', "{$name}={$value}"];
        }

        return $flags;
    }
}
