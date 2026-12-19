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
        foreach ($this->folders->readableFolderOf($actor) as $folder) {
            $environment = new EnvironmentVariableBag()->with('MODE', 'read')->with('FILE', $path);

            return $this->run($folder, $environment)->fileAt($path, self::BYTES_LIMIT);
        }

        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readImported(Actor $actor, string $path, array $privateFiles): Option
    {
        foreach ($this->folders->readableFolderOf($actor) as $folder) {
            $environment = new EnvironmentVariableBag()
                ->with('MODE', 'read')
                ->with('FILE', $path)
                ->with('IMPORTED', 'yes')
                ->with('PRIVATE_FILES', implode("\n", $privateFiles));

            return $this->run($folder, $environment)->fileAt($path, self::BYTES_LIMIT);
        }

        return None::create();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function list(Actor $actor, array $folders, string $fileName): array
    {
        foreach ($this->folders->readableFolderOf($actor) as $folder) {
            $folderList = implode(' ', $folders);

            $environment = new EnvironmentVariableBag()
                ->with('MODE', 'list')
                ->with('FOLDERS', $folderList)
                ->with('NAME', $fileName);

            $output = $this->run($folder, $environment);

            return $output->pathsNamed($fileName, self::FILES_LIMIT);
        }

        return [];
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
