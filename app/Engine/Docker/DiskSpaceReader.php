<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dtos\Container;
use App\Engine\Docker\Dtos\ContainerStart;
use App\Engine\Docker\Dtos\DiskSpace;
use App\Engine\Docker\Dtos\DockerImage;
use App\Engine\Docker\Dtos\Mount;
use App\Engine\Docker\Exceptions\DiskUnreachable;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;

/**
 * Measures the disk a folder or a volume lies on, from the Docker that runs the agents.
 */
final readonly class DiskSpaceReader
{
    private const string IMAGE = 'journal-disk-space';

    private const string DOCKERFILE = 'app/Engine/Docker/resources/disk-space/Dockerfile';

    private const string MOUNTED_FOLDER = '/files';

    private const int SECONDS_LIMIT = 20;

    public function __construct(private DockerService $docker) {}

    /**
     * The space of the disk under the folder or the volume of that name.
     *
     * @param  string  $source
     * @return DiskSpace
     *
     * @throws DiskUnreachable when the agents' Docker does not reach it
     */
    public function read(string $source): DiskSpace
    {
        $this->docker->buildImage(new DockerImage(self::IMAGE, base_path(self::DOCKERFILE)));

        $start = ContainerStart::from([
            'image' => self::IMAGE,
            'name' => self::IMAGE.'-'.Str::lower((string) Str::ulid()),
            'command' => [
                'df',
                '-P',
                '-k',
                self::MOUNTED_FOLDER,
            ],
            'mounts' => [
                Mount::from(['source' => $source, 'target' => self::MOUNTED_FOLDER, 'isReadOnly' => true]),
            ],
        ]);

        try {
            $report = $this->docker->withTemporaryContainer($start, $this->reportOf(...));
        } catch (RequestException $failure) {
            throw DiskUnreachable::of($source);
        }

        return DiskSpace::fromDiskReport($report)->getOrThrow(DiskUnreachable::of($source));
    }

    /**
     * What the container printed; nothing when its command failed.
     */
    private function reportOf(Container $container): string
    {
        $isMeasured = $this->docker->waitForExit($container->id, self::SECONDS_LIMIT) === 0;

        if ($isMeasured) {
            return $this->docker->outputOf($container->id);
        }

        return '';
    }
}
