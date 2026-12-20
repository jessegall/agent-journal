<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Dto\CheckoutFileOutput;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Engine\Projects\Dto\WorkingFolder;
use Override;

/**
 * Reads the files of an agent's folder in a short-lived container that sees the folder read only, as the agent's user.
 */
final readonly class DockerCheckoutFileReader implements CheckoutFileReader
{
    /**
     * The bytes limit.
     */
    public const int BYTES_LIMIT = 262144;

    /**
     * The files limit.
     */
    public const int FILES_LIMIT = 200;

    public function __construct(private CheckoutFileRunner $runner, private WorkingFolderReader $folders) {}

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
        return $this->folders->readableFolderOf($actor)->map($this->run(?, $environment));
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
