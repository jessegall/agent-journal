<?php

declare(strict_types=1);

namespace Tests\Deprecated\Support\Installation;

use Illuminate\Support\Facades\File;

/**
 * The mock docker program of tests/Deprecated/Support/Installation/bin, through the folder it keeps its record in: every
 * call a script made, and what the test notifies it to do next.
 */
final readonly class MockDocker
{
    /**
     * The Docker address a script under test is given: a docker program that is not the mock fails on it at once,
     * so the normal suite never reaches a real Docker.
     */
    public const string NO_REAL_DOCKER = 'unix:///nonexistent/mock-only.sock';

    public function __construct(public string $folder) {}

    /**
     * Makes every later Docker call that holds the part fail.
     */
    public function failCallsHolding(string $piece): void
    {
        File::append("{$this->folder}/failing", $piece."\n");
    }

    /**
     * Lets every Docker call succeed again after failCallsHolding.
     */
    public function stopFailingCalls(): void
    {
        File::delete("{$this->folder}/failing");
    }

    /**
     * Makes the next Docker call that holds the part fail once as Docker itself fails, with exit code 125.
     */
    public function failOnceAsDocker(string $piece): void
    {
        File::append("{$this->folder}/docker-errors", $piece."\n");
    }

    /**
     * Makes another program of the machine hold these ports, so neither curl nor Docker finds them free.
     */
    public function holdPorts(int ...$ports): void
    {
        File::put("{$this->folder}/taken-ports", implode("\n", $ports)."\n");
    }

    /**
     * Makes Docker hold these volumes, which a later removal takes away.
     */
    public function holdVolumes(string ...$volumes): void
    {
        File::put("{$this->folder}/volumes", implode("\n", $volumes)."\n");
    }

    /**
     * The volumes Docker still holds.
     *
     * @return list<string>
     */
    public function volumes(): array
    {
        $volumes = "{$this->folder}/volumes";

        return File::exists($volumes) ? array_values(array_filter(explode("\n", File::get($volumes)))) : [];
    }

    /**
     * Makes every later build come out of Docker's cache: the same image as the build before it.
     */
    public function buildFromCache(): void
    {
        File::put("{$this->folder}/cached", '');
    }

    public function cacheImages(string ...$images): void
    {
        File::put("{$this->folder}/cached-images", implode("\n", $images)."\n");
    }

    public function buildsOf(string $image): int
    {
        $key = str_replace([':', '/'], '-', $image);
        $file = "{$this->folder}/builds-{$key}";

        return File::exists($file) ? (int) File::get($file) : 0;
    }

    /**
     * Makes the accounts container hold the file of its first Claude Code account with the content given.
     */
    public function holdAccountFile(string $name, string $content): void
    {
        File::ensureDirectoryExists("{$this->folder}/held-account");
        File::put("{$this->folder}/held-account/{$name}", $content);
    }

    /**
     * Makes every later play of a scenario fail once its steps ran.
     */
    public function failPlays(): void
    {
        File::put("{$this->folder}/play-fails", '');
    }

    /**
     * Every argument the last play of a scenario was given, each one whole.
     *
     * @return list<string>
     */
    public function playArguments(): array
    {
        return explode("\n", rtrim(File::get("{$this->folder}/play-arguments"), "\n"));
    }

    /**
     * The scratch folder the recording script made for the last play.
     */
    public function playScratchFolder(): string
    {
        return trim(File::get("{$this->folder}/play-scratch"));
    }

    /**
     * The content the sign-in file had that the last play's own terminal was lent while it played.
     */
    public function fileLentToPlay(string $name): string
    {
        return File::get("{$this->folder}/lent/{$name}");
    }

    /**
     * Whether Docker was asked for something that holds every part given, in one call.
     */
    public function wasRequested(string ...$pieces): bool
    {
        return array_any(
            $this->calls(),
            fn (string $call): bool => array_all($pieces, fn (string $piece): bool => str_contains($call, $piece)),
        );
    }

    /**
     * Every call that holds the part, in the order made.
     *
     * @return list<string>
     */
    public function callsHolding(string $piece): array
    {
        return array_values(array_filter($this->calls(), fn (string $call): bool => str_contains($call, $piece)));
    }

    /**
     * Forgets the calls so far, so a test reads only those of its next run.
     */
    public function forgetCalls(): void
    {
        File::delete("{$this->folder}/calls.log");
    }

    /**
     * @return list<string>
     */
    public function calls(): array
    {
        $log = "{$this->folder}/calls.log";

        return File::exists($log) ? array_values(array_filter(explode("\n", File::get($log)))) : [];
    }

    /**
     * The environment a script under test runs in: the mock programs first on the path, and no real Docker.
     *
     * @return array<string, string>
     */
    public function environment(): array
    {
        return [
            'STAND_IN' => $this->folder,
            'PATH' => __DIR__.'/bin:'.getenv('PATH'),
            'DOCKER_HOST' => self::NO_REAL_DOCKER,
        ];
    }
}
