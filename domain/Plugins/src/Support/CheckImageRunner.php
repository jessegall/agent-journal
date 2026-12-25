<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Exceptions\ImageFetchFailed;
use Closure;
use Domain\Plugins\Dto\CheckImage;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\FilesToCheck;
use Psr\Log\LoggerInterface;

/**
 * Checks a snapshot in the image a plugin brings, by a container without network, keys or rights that sees only the
 * copy of this project, to read. It prints the same report as the checker of the journal.
 */
final readonly class CheckImageRunner
{
    /**
     * Where the container sees the copy of the project.
     */
    private const string PROJECT_FOLDER = '/project';

    /**
     * The seconds the first fetch of the image may take.
     */
    private const int FETCH_SECONDS_LIMIT = 300;

    private const int SECONDS_LIMIT = 1200;

    private const int MEMORY_GIGABYTES = 2;

    /**
     * The megabytes of its report Docker keeps; a longer one loses its start and cannot be read.
     */
    private const int LOG_MEGABYTES = 64;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private DockerService $docker,
        private LoggerInterface $log,
    ) {}

    /**
     * The report on the files of the snapshot. The closure is given no progress, as the image reports none, and how many
     * files there are, and says whether the check goes on.
     *
     * @param  CheckImage  $checkImage
     * @param  CheckoutSnapshot  $snapshot
     * @param  FilesToCheck  $files
     * @param  Closure(int, int): bool  $advance
     * @return CheckReport
     */
    public function reportOn(
        CheckImage $checkImage,
        CheckoutSnapshot $snapshot,
        FilesToCheck $files,
        Closure $advance,
    ): CheckReport {
        $total = count($snapshot->filesToCheck($files));

        if ($total === 0) {
            return CheckReport::incomplete('no-files');
        }

        try {
            $this->docker->fetchImage($checkImage->image, self::FETCH_SECONDS_LIMIT);
        } catch (ImageFetchFailed $failure) {
            $this->log->warning($failure->getMessage());

            return CheckReport::incomplete('image-unavailable');
        }

        $mount = MountSource::of(CheckoutSnapshotter::VOLUME)
            ->folder($snapshot->folder)
            ->readOnlyAt(self::PROJECT_FOLDER);

        $start = ContainerStart::shortLived($checkImage->image, new EnvironmentVariableBag(), [$mount])
            ->withCommand($checkImage->commandFor(self::PROJECT_FOLDER))
            ->isolatedWithin(ContainerLimit::of(cores: 1, memory: self::MEMORY_GIGABYTES))
            ->withLogOf(self::LOG_MEGABYTES);

        $result = $this->containers->followedResultOf(
            $start,
            self::SECONDS_LIMIT,
            static fn (): bool => $advance(0, $total),
        );

        return CheckReport::ofContainer($result)->within($files);
    }
}
