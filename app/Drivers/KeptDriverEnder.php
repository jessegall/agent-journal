<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\ExecState;
use App\Engine\Docker\Dto\Mount;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Sleep;

/**
 * Ends kept drivers that did not end by themselves, with one command run in their agent's container.
 */
final readonly class KeptDriverEnder
{
    private const string SCRIPT = 'journal-provider-end.sh';

    /**
     * How often to look whether the command is done, and how long to wait between.
     */
    private const int DONE_TRIES = 100;

    private const int DONE_MILLISECONDS = 100;

    public function __construct(
        private DockerService $docker,
        private Filesystem $files,
    ) {}

    /**
     * Ends the driver of the folder, as the container knows it, and says whether all of it is gone.
     */
    public function hasEnded(string $containerId, string $folder): bool
    {
        return $this->hasRun($containerId, ['one', $folder]);
    }

    /**
     * Ends every driver held open in the container, also one whose folder is gone, and says whether all are gone.
     */
    public function hasEndedAll(string $containerId): bool
    {
        return $this->hasRun($containerId, ['all', Mount::DRIVER_STDIO_FOLDER.'/']);
    }

    /**
     * Runs the script in the container and says whether it ended well.
     *
     * @param  string  $containerId
     * @param  list<string>  $arguments
     * @return bool
     */
    private function hasRun(string $containerId, array $arguments): bool
    {
        $script = $this->files->get(__DIR__.'/scripts/'.self::SCRIPT);
        $command = ['sh', '-c', $script, 'journal-provider-end', ...$arguments];
        $exec = ExecStart::inContainerFolder($command, new EnvironmentVariableBag());
        $execId = $this->docker->createExec($containerId, $exec);

        $this->docker->runDetachedExec($execId);

        return $this->stateWhenDone($execId)->exitCode->filter(static fn (int $code): bool => $code === 0)->isDefined();
    }

    /**
     * Where the command stands once it ended, or after the last look.
     */
    private function stateWhenDone(string $execId): ExecState
    {
        $state = $this->docker->execState($execId);
        $tries = 0;

        while ($state->isRunning && $tries < self::DONE_TRIES) {
            Sleep::for(self::DONE_MILLISECONDS)->milliseconds();

            $state = $this->docker->execState($execId);
            $tries++;
        }

        return $state;
    }
}
