<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\Container;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\DiskSpace;
use App\Engine\Docker\Dto\DockerImage;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Exceptions\DiskUnreachable;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Str;

/**
 * Measures the disk a folder or a volume lies on, from the Docker that runs the agents.
 */
final readonly class DiskSpaceReader
{
    /**
     * The image.
     */
    private const string IMAGE = 'journal-disk-space';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'app/Engine/Docker/resources/disk-space/Dockerfile';

    /**
     * The mounted folder.
     */
    private const string MOUNTED_FOLDER = '/files';

    /**
     * The seconds limit.
     */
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

        $id = (string) Str::ulid();
        $name = self::IMAGE.'-'.Str::lower($id);

        $start = new ContainerStart(
            image: self::IMAGE,
            name: $name,
            command: [
                'df',
                '-P',
                '-k',
                self::MOUNTED_FOLDER,
            ],
            mounts: [
                Mount::readOnly($source, self::MOUNTED_FOLDER),
            ],
        );

        try {
            $report = $this->docker->withTemporaryContainer($start, $this->reportOf(...));
        } catch (RequestException $failure) {
            throw DiskUnreachable::of($source);
        }

        return $report->flatMap(DiskSpace::fromDiskReport(...))->getOrThrow(DiskUnreachable::of($source));
    }

    /**
     * What the container printed; none when its command failed.
     *
     * @param  Container  $container
     * @return Option<string>
     */
    private function reportOf(Container $container): Option
    {
        $isMeasured = $this->docker->waitForExit($container->id, self::SECONDS_LIMIT) === 0;

        if ($isMeasured) {
            return new Some($this->docker->outputOf($container->id));
        }

        return None::create();
    }
}
