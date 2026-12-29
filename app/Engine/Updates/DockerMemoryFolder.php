<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Machine\MachineShares;
use App\Engine\Options\Option;
use App\Engine\Updates\Dto\DockerResize;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * What the journal and the script that divides the memory of the machine, scripts/lib/docker-memory.sh, tell each other
 * through files in the updates folder: that script runs outside Docker, where the journal reaches nothing else.
 */
final readonly class DockerMemoryFolder
{
    public function __construct(
        private Filesystem $files,
        private SharedFileReader $shared,
        private MachineShares $shares,
        #[Config('journal.updates.folder')]
        private string $folder,
    ) {}

    /**
     * Writes the most memory agents and their commands may use together, as the settings and the machine say now.
     */
    public function writeAgentMemory(): void
    {
        foreach ($this->shares->agentBytes() as $bytes) {
            $this->write('agent-memory', $bytes);
        }
    }

    /**
     * How many rounds in a row the script found Docker behind the other programs of the machine; none where it does not
     * look at that.
     *
     * @return Option<int>
     */
    public function lowPriorityRounds(): Option
    {
        return $this->textOf('docker-low-rounds')->map(intval(...));
    }

    /**
     * Whether the script can give Docker another amount of memory on this machine.
     */
    public function canResizeDocker(): bool
    {
        return $this->textOf('docker-app')->isDefined();
    }

    /**
     * The projects whose containers stop while Docker restarts, by the names of their Compose projects.
     *
     * @return list<string>
     */
    public function projects(): array
    {
        return $this->textOf('docker-projects')
            ->map(static fn (string $names): array => explode("\n", $names))
            ->getOrElse([]);
    }

    /**
     * Requests the memory that was chosen for Docker, or the calculated amount, unless Docker has that already.
     */
    public function requestDockerMemory(): void
    {
        if (! $this->canResizeDocker()) {
            return;
        }

        foreach ($this->shares->wantedTotalBytes() as $bytes) {
            if ($this->shares->givenTotalBytes()->select($bytes)->isEmpty()) {
                $this->write('docker-memory', intdiv($bytes, MachineShares::MEGABYTE));
            }
        }
    }

    /**
     * Requests that Docker restarts with the memory it has, where it can be restarted from the journal.
     */
    public function requestDockerRestart(): void
    {
        if ($this->canResizeDocker()) {
            $this->write('docker-restart', 'yes');
        }
    }

    /**
     * Requests that Docker keeps the memory it has, which counts until it restarts.
     */
    public function cancel(): void
    {
        $this->files->delete("{$this->folder}/docker-memory");
        $this->files->delete("{$this->folder}/docker-restart");

        $this->write('docker-memory-cancel', 'yes');
    }

    /**
     * The restart that runs or ended a moment ago; a request the script did not take yet is one that begins.
     *
     * @return Option<DockerResize>
     */
    public function resize(): Option
    {
        $now = CarbonImmutable::now();

        $requestedAt = $this->shared->writtenAt("{$this->folder}/docker-memory");

        $restart = $this->textOf('docker-restart')->map(fn (): DockerResize => DockerResize::requested(
            $this->givenMegabytes(),
            $this->givenMegabytes(),
            $this->shared->writtenAt("{$this->folder}/docker-restart")->getOrElse($now),
        ));

        return $this->textOf('docker-memory')
            ->map(fn (string $megabytes): DockerResize => DockerResize::requested(
                $this->givenMegabytes(),
                (int) $megabytes,
                $requestedAt->getOrElse($now),
            ))
            ->orElse($restart)
            ->orElse($this->textOf('docker-resize')->flatMap(DockerResize::ofFile(...)))
            ->filter(static fn (DockerResize $resize): bool => $resize->isShownAt($now));
    }

    /**
     * The megabytes Docker has now; zero where they are not known.
     */
    private function givenMegabytes(): int
    {
        return intdiv($this->shares->givenTotalBytes()->getOrElse(0), MachineShares::MEGABYTE);
    }

    /**
     * Writes the file of that name with one line.
     */
    private function write(string $name, int|string $line): void
    {
        $this->files->ensureDirectoryExists($this->folder);
        $this->files->put("{$this->folder}/{$name}", $line.PHP_EOL);
    }

    /**
     * What the file of that name holds, without the end of its last line; none for no file or an empty one.
     *
     * @param  string  $name
     * @return Option<string>
     */
    private function textOf(string $name): Option
    {
        return $this->shared->textOf("{$this->folder}/{$name}")->map(trim(...))->flatMap(Option::fromValue(...));
    }
}
