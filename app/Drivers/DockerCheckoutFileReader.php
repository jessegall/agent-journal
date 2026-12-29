<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Dto\CheckoutFileOutput;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Projects\Dto\SharedFiles;
use App\Engine\Projects\Dto\WorkingFolder;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\Utils\SharedAnswers;
use Override;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads the files of an agent's folder in a short-lived container that sees the folder read only, as the agent's user.
 * Agents whose folders hold the same files share what is read.
 */
#[Scoped]
final readonly class DockerCheckoutFileReader implements CheckoutFileReader
{
    public const int BYTES_LIMIT = 262144;

    public const int FILES_LIMIT = 200;

    /**
     * How long what was read of a commit serves other agents, in seconds. Its files stay the same.
     */
    private const int COMMIT_SECONDS = 3600;

    /**
     * How long what was read of a folder serves the others that only read it, in seconds. Someone may change its files
     * meanwhile, so it is no longer than agents that were started together take to begin.
     */
    private const int FOLDER_SECONDS = 60;

    /**
     * How long one agent may be reading a file before another one reads it too, in seconds.
     */
    private const int READING_SECONDS = 60;

    public function __construct(
        private CheckoutFileRunner $runner,
        private WorkingFolderReader $folders,
        private DriverRunStore $runs,
        private SharedAnswers $answers,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(Actor $actor, string $path): Option
    {
        return $this->fileOf($actor, $path, new EnvironmentVariableBag());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readImported(Actor $actor, string $path, array $privateFiles): Option
    {
        $environment = new EnvironmentVariableBag()
            ->with('IMPORTED', 'yes')
            ->with('PRIVATE_FILES', implode("\n", $privateFiles));

        return $this->fileOf($actor, $path, $environment);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function list(Actor $actor, array $folders, string $fileName): array
    {
        $environment = new EnvironmentVariableBag()
            ->with('MODE', 'list')
            ->with('FOLDERS', implode(' ', $folders))
            ->with('NAME', $fileName);

        return $this->outputFor($actor, $environment)
            ->map(static fn (CheckoutFileOutput $output): array => $output->pathsNamed($fileName, self::FILES_LIMIT))
            ->getOrElse([]);
    }

    /**
     * The file at the path; none without a folder the actor can read, or without the file.
     *
     * @param  Actor  $actor
     * @param  string  $path
     * @param  EnvironmentVariableBag  $environment
     * @return Option<string>
     */
    private function fileOf(Actor $actor, string $path, EnvironmentVariableBag $environment): Option
    {
        $fileEnvironment = $environment->with('MODE', 'read')->with('FILE', $path);

        return $this->outputFor($actor, $fileEnvironment)
            ->flatMap(static fn (CheckoutFileOutput $output): Option => $output->fileAt($path, self::BYTES_LIMIT));
    }

    /**
     * What the script printed in the folder the actor can read; none without such a folder.
     *
     * @param  Actor  $actor
     * @param  EnvironmentVariableBag  $environment
     * @return Option<CheckoutFileOutput>
     */
    private function outputFor(Actor $actor, EnvironmentVariableBag $environment): Option
    {
        return $this->folders->readableFolderOf($actor)->map($this->outputIn(?, $actor, $environment));
    }

    /**
     * What the script printed in the folder, or in one of another agent that holds the same files.
     */
    private function outputIn(
        WorkingFolder $folder,
        Actor $actor,
        EnvironmentVariableBag $environment,
    ): CheckoutFileOutput {
        $sharedFiles = $folder->sharedFiles
            ->filter(fn (SharedFiles $files): bool => ! $files->areOwn || ! $this->hasWorked($actor));

        foreach ($sharedFiles as $files) {
            $asked = json_encode([$files->key, $environment->entries()], JSON_THROW_ON_ERROR);
            $cacheKey = 'checkout-files.'.hash('xxh128', $asked);
            $keptSeconds = $files->areOwn ? self::COMMIT_SECONDS : self::FOLDER_SECONDS;

            $printed = $this->answers->remember(
                $cacheKey,
                $keptSeconds,
                self::READING_SECONDS,
                fn (): string => $this->run($folder, $environment)->printed(),
            );

            return CheckoutFileOutput::fromPrinted($printed);
        }

        return $this->run($folder, $environment);
    }

    /**
     * Whether the files of its folder may differ from those it began with: the actor changed one, or it ran before.
     */
    private function hasWorked(Actor $actor): bool
    {
        $filters = DriverRunFilters::byActors($actor->actorId());

        return $this->runs->exists($filters->ended()) || $this->runs->exists($filters->withFileChanges());
    }

    /**
     * What the script printed seeing the folder read only.
     *
     * @param  WorkingFolder  $folder
     * @param  EnvironmentVariableBag  $environment
     * @return CheckoutFileOutput
     */
    private function run(WorkingFolder $folder, EnvironmentVariableBag $environment): CheckoutFileOutput
    {
        $mounts = $folder->readOnlyMountsAt(CheckoutFileRunner::CHECKOUT_FOLDER);

        $limitedEnvironment = $environment
            ->with('BYTES_LIMIT', (string) self::BYTES_LIMIT)
            ->with('FILES_LIMIT', (string) self::FILES_LIMIT);

        return $this->runner->run($mounts, $limitedEnvironment);
    }
}
