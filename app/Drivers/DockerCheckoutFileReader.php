<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Dto\CheckoutFileOutput;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Projects\Dto\WorkingFolder;
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use Illuminate\Contracts\Cache\Repository;
use Override;

/**
 * Reads the files of an agent's folder in a short-lived container that sees the folder read only, as the agent's user.
 * Agents that start together on one commit share what is read, as their copies hold the same files.
 */
final readonly class DockerCheckoutFileReader implements CheckoutFileReader
{
    public const int BYTES_LIMIT = 262144;

    public const int FILES_LIMIT = 200;

    /**
     * How long what was read of a commit serves other agents, in seconds.
     */
    private const int SHARED_SECONDS = 60;

    public function __construct(
        private CheckoutFileRunner $runner,
        private WorkingFolderReader $folders,
        private DriverRunStore $runs,
        private Repository $cache,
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
     * What the script printed in the folder, or in one with the same files while this one is as it was made: an agent that
     * ran may have changed its own.
     */
    private function outputIn(
        WorkingFolder $folder,
        Actor $actor,
        EnvironmentVariableBag $environment,
    ): CheckoutFileOutput {
        $startKey = $folder->startKey->filterNot(fn (): bool => $this->hasRun($actor));

        foreach ($startKey as $key) {
            $asked = json_encode([$key, $environment->entries()], JSON_THROW_ON_ERROR);
            $cacheKey = 'checkout-files.'.hash('xxh128', $asked);

            $printed = $this->cache->remember(
                $cacheKey,
                self::SHARED_SECONDS,
                fn (): string => $this->run($folder, $environment)->printed(),
            );

            return CheckoutFileOutput::fromPrinted($printed);
        }

        return $this->run($folder, $environment);
    }

    /**
     * Whether the actor ever ran, so its folder may differ from the one it began with.
     */
    private function hasRun(Actor $actor): bool
    {
        return $this->runs->findFirst(DriverRunFilters::byActors($actor->actorId()))->isDefined();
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
