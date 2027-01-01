<?php

declare(strict_types=1);

namespace App\Engine\Updates;

use App\Engine\Machine\MachineShares;
use App\Engine\Options\Option;
use App\Engine\Updates\Dto\DockerResize;
use App\Engine\Updates\Dto\PendingRequest;
use Carbon\CarbonImmutable;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Filesystem\Filesystem;

/**
 * What the journal and the script that divides the memory of the machine, scripts/lib/docker-memory.sh, tell each other
 * through files: that script runs outside Docker, where the journal reaches nothing else.
 */
#[Scoped]
final readonly class DockerMemoryFolder
{
    public function __construct(
        private Filesystem $files,
        private SharedFileReader $shared,
        private MachineShares $shares,
        private PendingRequestReader $pending,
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
        $this->files->delete($this->requestPath('docker-memory'));
        $this->files->delete($this->requestPath('docker-restart'));

        $this->write('docker-memory-cancel', 'yes');
    }

    /**
     * The restart that runs or ended a moment ago; a request that is not done yet is one that begins.
     *
     * @return Option<DockerResize>
     */
    public function resize(): Option
    {
        $now = CarbonImmutable::now();

        $restart = $this->pending->of('docker-restart')->map(fn (PendingRequest $request): DockerResize => $this->resizeTo(
            $this->givenMegabytes(),
            $request,
        ));

        return $this->pending->of('docker-memory')
            ->map(fn (PendingRequest $request): DockerResize => $this->resizeTo((int) $request->text, $request))
            ->orElse($restart)
            ->orElse($this->textOf('docker-resize')->flatMap(DockerResize::ofFile(...)))
            ->filter(static fn (DockerResize $resize): bool => $resize->isShownAt($now));
    }

    /**
     * The restart to that many megabytes a request asks for.
     */
    private function resizeTo(int $megabytes, PendingRequest $request): DockerResize
    {
        return DockerResize::requested($this->givenMegabytes(), $megabytes, $request->at);
    }

    /**
     * The megabytes Docker has now; zero where they are not known.
     */
    private function givenMegabytes(): int
    {
        return intdiv($this->shares->givenTotalBytes()->getOrElse(0), MachineShares::MEGABYTE);
    }

    /**
     * Writes the request file of that name with one line.
     */
    private function write(string $name, int|string $line): void
    {
        $path = $this->requestPath($name);

        $this->files->ensureDirectoryExists(dirname($path));

        $this->files->put($path, $line.PHP_EOL);
    }

    /**
     * Where the request file of that name lies.
     */
    private function requestPath(string $name): string
    {
        return "{$this->folder}/".UpdateFolder::REQUESTS."/{$name}";
    }

    /**
     * What the report of that name holds, without the end of its last line; none for no report or an empty one.
     *
     * @param  string  $name
     * @return Option<string>
     */
    private function textOf(string $name): Option
    {
        return $this->shared->textOf("{$this->folder}/".UpdateFolder::REPORTS."/{$name}")
            ->map(trim(...))
            ->flatMap(Option::fromValue(...));
    }
}
