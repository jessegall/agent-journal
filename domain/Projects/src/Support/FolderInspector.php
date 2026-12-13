<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\DockerImage;
use App\Engine\Docker\Dtos\Mount;
use Domain\Projects\Dtos\FolderInspection;
use Domain\Projects\Models\ProjectStorage;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;

/**
 * Inspects a folder through the agents' Docker, as the agents' user, without changing a file in it.
 */
final readonly class FolderInspector
{
    private const string IMAGE = 'journal-folder-check';

    private const string DOCKERFILE = 'domain/Projects/resources/folder-check/Dockerfile';

    private const string MOUNTED_FOLDER = '/folder';

    private const int SECONDS_LIMIT = 60;

    public function __construct(
        private DockerService $docker,
        private FolderSourceResolver $folderSources,
    ) {}

    /**
     * What the inspection found in the connected folder, named in its findings by its place on the server.
     */
    public function inspect(ProjectStorage $storage): FolderInspection
    {
        $source = $this->folderSources->sourceOf($storage);

        $this->docker->buildImage(new DockerImage(self::IMAGE, base_path(self::DOCKERFILE)));

        $start = ContainerStart::from([
            'image' => self::IMAGE,
            'name' => self::IMAGE.'-'.Str::lower((string) Str::ulid()),
            'command' => [],
            'environment' => [
                'FOLDER' => self::MOUNTED_FOLDER,
                'SHOWN_FOLDER' => $storage->location,
            ],
            'mounts' => [
                Mount::from(['source' => $source, 'target' => self::MOUNTED_FOLDER, 'isReadOnly' => true]),
            ],
            'workingFolder' => '/',
        ]);

        try {
            return $this->docker->withTemporaryContainer($start, $this->reportOf(...));
        } catch (RequestException $refusal) {
            return FolderInspection::refusedByDocker($source);
        }
    }

    /**
     * What the container printed, or that it did not end in time.
     */
    private function reportOf(Container $container): FolderInspection
    {
        $exitCode = $this->docker->waitForExit($container->id, self::SECONDS_LIMIT);

        if ($exitCode !== 0) {
            return FolderInspection::slow();
        }

        return FolderInspection::fromReport($this->docker->outputOf($container->id));
    }
}
