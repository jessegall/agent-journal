<?php

declare(strict_types=1);

namespace App\Drivers;

use App\Drivers\Dtos\CheckoutFileOutput;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\DockerImage;
use App\Engine\Projects\Contracts\CheckoutFileReader;
use App\Engine\Projects\Dtos\WorkingFolder;
use App\Engine\Projects\WorkingFolderReader;
use Override;
use PhpOption\None;
use PhpOption\Option;

/**
 * Reads the files of an agent's folder in a short-lived container that sees the folder read only, as the agent's user.
 */
final readonly class DockerCheckoutFileReader implements CheckoutFileReader
{
    private const string IMAGE = 'journal-checkout-files';

    private const string DOCKERFILE = 'app/Drivers/resources/checkout-files/Dockerfile';

    private const string CHECKOUT_FOLDER = '/checkout';

    public const int BYTES_LIMIT = 262144;

    public const int FILES_LIMIT = 200;

    private const int SECONDS_LIMIT = 60;

    public function __construct(private DockerService $docker, private WorkingFolderReader $folders) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function read(Actor $actor, string $path): Option
    {
        foreach ($this->folders->readableFolderOf($actor) as $folder) {
            return $this->run($folder, ['MODE' => 'read', 'FILE' => $path])->fileAt($path, self::BYTES_LIMIT);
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
            $output = $this->run($folder, ['MODE' => 'list', 'FOLDERS' => $folderList, 'NAME' => $fileName]);

            return $output->pathsNamed($fileName, self::FILES_LIMIT);
        }

        return [];
    }

    /**
     * What the reader printed in a container that sees the folder read only.
     *
     * @param  array<string, string>  $environment
     * @return CheckoutFileOutput
     */
    private function run(WorkingFolder $folder, array $environment): CheckoutFileOutput
    {
        $this->docker->buildImage(new DockerImage(self::IMAGE, base_path(self::DOCKERFILE)));

        $values = [
            'CHECKOUT' => self::CHECKOUT_FOLDER,
            'BYTES_LIMIT' => (string) self::BYTES_LIMIT,
            'FILES_LIMIT' => (string) self::FILES_LIMIT,
            ...$environment,
        ];

        $mounts = $folder->readOnlyMountsAt(self::CHECKOUT_FOLDER);
        $start = ContainerStart::shortLived(self::IMAGE, $values, $mounts);

        return $this->docker->withTemporaryContainer($start, $this->outputOf(...));
    }

    /**
     * What the container printed once it ended.
     */
    private function outputOf(Container $container): CheckoutFileOutput
    {
        $this->docker->waitForExit($container->id, self::SECONDS_LIMIT);

        return CheckoutFileOutput::fromPrinted($this->docker->outputOf($container->id));
    }
}
