<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Docker\Exceptions\ImageFetchFailed;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Closure;
use Domain\Plugins\Dto\CheckImage;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\CheckReport;
use Domain\Plugins\Dto\FilesToCheck;
use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Dto\ProjectFolders;
use Domain\Plugins\Dto\ScanStep;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Enums\ScanStage;
use Psr\Log\LoggerInterface;

/**
 * Checks a snapshot in the image a plugin brings, by a container without network, keys or rights that sees only the
 * copy of this project, to read. It prints the report the journal reads.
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

    /**
     * Where the container reads the list of the files it is to check, in the copy.
     */
    private const string CHANGES_FILE = '.journal-changes.json';

    private const int SECONDS_LIMIT = 1620;

    /**
     * The seconds the command that looks for the folders may take.
     */
    private const int SEARCH_SECONDS_LIMIT = 300;

    private const int MEMORY_GIGABYTES = 2;

    private const int SCAN_CPU_SHARES = 128;

    /**
     * The megabytes of its report Docker keeps; a longer one loses its start and cannot be read.
     */
    private const int LOG_MEGABYTES = 64;

    /**
     * What the lines start with that a scanner prints as it reads the files and as it starts to judge them.
     */
    private const string READING_LINE = 'Reading ';

    private const string JUDGING_LINE = 'Judging by ';

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private DockerService $docker,
        private LoggerInterface $log,
        private ScanCounter $counter,
        private ScanCores $cores,
        private SnapshotVolume $volume,
        private PluginContainerPreparer $preparer,
    ) {}

    /**
     * The report on the files of the snapshot. The closure is given how many files the image says it is through, how many
     * there are and the stage it names, and says whether the check goes on.
     *
     * @param  string  $projectId
     * @param  MountSource  $data  the folder the plugin keeps in the project
     * @param  CheckImage  $checkImage
     * @param  CheckoutSnapshot  $snapshot
     * @param  FilesToCheck  $files
     * @param  Closure(int, int, Option<ScanStep>=): bool  $advance
     * @return CheckReport
     */
    public function reportOn(
        string $projectId,
        MountSource $data,
        CheckImage $checkImage,
        CheckoutSnapshot $snapshot,
        FilesToCheck $files,
        Closure $advance,
    ): CheckReport {
        $judged = $snapshot->filesToCheck($files);
        $total = count($judged);

        if ($total === 0) {
            return CheckReport::incomplete('no-files');
        }

        if (! $this->hasFetched($checkImage)) {
            return CheckReport::incomplete('image-unavailable');
        }

        if ($snapshot->reach->is(RunReach::Changes) && $checkImage->takes(PluginToolDescription::CHANGES)) {
            $list = (string) json_encode($judged);

            if (! $this->volume->write($snapshot->folder, self::CHANGES_FILE, $list)) {
                return CheckReport::incomplete('checker-unavailable');
            }
        }

        $start = $this->scanStartOf($projectId, $data, $checkImage, $snapshot)->withLogOf(self::LOG_MEGABYTES);

        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)
            ->followedBy(fn (string $printed): bool => $this->advanced($printed, $total, $advance));

        return CheckReport::ofContainer($this->containers->run($container))->within($files);
    }

    /**
     * Gives the closure the scan's progress; whether the scan goes on. For one that names its stages, reading fills the
     * first half of the percentage it prints and judging the second.
     *
     * @param  string  $printed
     * @param  int  $total
     * @param  Closure(int, int, Option<ScanStep>=): bool  $advance
     * @return bool
     */
    private function advanced(string $printed, int $total, Closure $advance): bool
    {
        if (str_contains($printed, self::JUDGING_LINE)) {
            return $advance($total, $total, new Some(new ScanStep(ScanStage::Judging, 0)));
        }

        if (! str_contains($printed, self::READING_LINE)) {
            return $advance($this->counter->filesIn($printed, $total), $total);
        }

        $percentage = min(100, $this->counter->percentageIn($printed)->getOrElse(0) * 2);
        $files = intdiv($total * $percentage, 100);

        return $advance($files, $total, new Some(new ScanStep(ScanStage::Reading, $percentage)));
    }

    /**
     * The folders to check and to leave out, as the image prints them; none when it found nothing.
     *
     * @param  CheckImage  $checkImage  with the command that looks for them
     * @param  CheckoutSnapshot  $snapshot
     * @return Option<ProjectFolders>
     */
    public function findFolders(CheckImage $checkImage, CheckoutSnapshot $snapshot): Option
    {
        if (! $this->hasFetched($checkImage)) {
            return new None();
        }

        $search = self::startOf($checkImage, $snapshot, new EnvironmentVariableBag(), [], cores: 1);
        $start = $this->preparer->prepared($search);

        $container = new ShortLivedContainer($start, self::SEARCH_SECONDS_LIMIT)
            ->followedBy(static fn (): bool => true);

        return new Some($this->containers->run($container))
            ->filter(static fn (ContainerResult $result): bool => $result->hasExitedWith(0))
            ->flatMap(static fn (ContainerResult $result): Option => ProjectFolders::fromPrinted($result->output))
            ->filterNot(static fn (ProjectFolders $folders): bool => $folders->isEmpty());
    }

    /**
     * Whether the image is here, after fetching it when it was not.
     */
    private function hasFetched(CheckImage $checkImage): bool
    {
        try {
            $this->docker->fetchImage($checkImage->image, self::FETCH_SECONDS_LIMIT);

            return true;
        } catch (ImageFetchFailed $failure) {
            $this->log->warning($failure->getMessage(), [RecordSystemLogEntryData::COULD_NOT_WORK => true]);

            return false;
        }
    }

    /**
     * The start of a scan, with what the scans of the project remember at /cache and the plugin's folder at /data.
     */
    private function scanStartOf(
        string $projectId,
        MountSource $data,
        CheckImage $checkImage,
        CheckoutSnapshot $snapshot,
    ): ContainerStart {
        $environment = new EnvironmentVariableBag()
            ->with('XDG_CACHE_HOME', PluginToolContainer::MEMORY_FOLDER)
            ->with('REPORT', PluginToolContainer::DATA_FOLDER.'/report.json');

        $memory = PluginMemoryVolume::of($projectId);

        $mounts = [
            $memory->mountAt(PluginToolContainer::MEMORY_FOLDER, false),
            $data->mountAt(PluginToolContainer::DATA_FOLDER, false),
        ];

        $places = [PluginToolDescription::PROJECT_ID => strtolower($projectId)];

        if ($snapshot->reach->is(RunReach::Changes)) {
            $places[PluginToolDescription::CHANGES] = self::PROJECT_FOLDER.'/'.self::CHANGES_FILE;
        }

        $capacity = $this->docker->machineCapacity();
        $canGiveWay = $capacity->hasCpuShares && $capacity->hasCpuQuota;

        $start = self::startOf(
            $checkImage,
            $snapshot,
            $environment,
            $mounts,
            $this->cores->now($canGiveWay),
            $places,
            Option::when($canGiveWay, self::SCAN_CPU_SHARES),
        );

        return $this->preparer->prepared($start, $memory, $data);
    }

    /**
     * The start of the image's command on the copy of the project.
     *
     * @param  CheckImage  $checkImage
     * @param  CheckoutSnapshot  $snapshot
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $mounts  those beside the copy
     * @param  int  $cores
     * @param  array<string, string>  $places
     * @param  Option<int>  $shares
     * @return ContainerStart
     */
    private static function startOf(
        CheckImage $checkImage,
        CheckoutSnapshot $snapshot,
        EnvironmentVariableBag $environment,
        array $mounts,
        int $cores,
        array $places = [],
        Option $shares = new None(),
    ): ContainerStart {
        $copy = MountSource::of(CheckoutSnapshotter::VOLUME)
            ->folder($snapshot->folder)
            ->readOnlyAt(self::PROJECT_FOLDER);

        $limit = ContainerLimit::of(cores: $cores, memory: self::MEMORY_GIGABYTES);

        foreach ($shares as $weight) {
            $limit = $limit->withCpuShares($weight);
        }

        return ContainerStart::shortLived($checkImage->image, $environment, [$copy, ...$mounts])
            ->withCommand($checkImage->commandFor(self::PROJECT_FOLDER, $places))
            ->isolatedWithin($limit);
    }
}
