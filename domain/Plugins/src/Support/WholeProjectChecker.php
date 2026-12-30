<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Closure;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\FilesToCheck;
use Domain\Plugins\Dto\ScanStep;
use Domain\Plugins\Enums\ScanStage;

/**
 * Checks a whole project at once with Code Commandments, in every language and with every rule that is on: the checker
 * finds the folders itself. What it remembers of a project stays in a volume of that project, so a next check is quick.
 */
final readonly class WholeProjectChecker
{
    /**
     * What the name of the volume with what the checker remembers of a project starts with.
     */
    private const string MEMORY_VOLUME = 'journal-plugin-memory-';

    /**
     * The gigabytes a first check of a large project needs.
     */
    private const int MEMORY_GIGABYTES = 2;

    /**
     * The seconds a first check of a large project may take. With the copy before it the check ends before the worker of
     * long jobs is stopped.
     */
    private const int SECONDS_LIMIT = 1620;

    /**
     * The megabytes of its report Docker keeps; a longer one loses its start and cannot be read.
     */
    private const int LOG_MEGABYTES = 64;

    /**
     * Where the snapshot of every run stands in the container, as the checker keeps its memory by the path of a project.
     */
    private const string PROJECT_FOLDER = '/snapshots/project';

    /**
     * What the line starts with that the checker prints as it starts to judge.
     */
    private const string JUDGING_LINE = 'Judging by ';

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private ScanCounter $counter,
        private ScanCores $cores,
    ) {}

    /**
     * The volume with what the checker remembers of the project.
     */
    public static function memoryOf(string $projectId): MountSource
    {
        return MountSource::of(self::MEMORY_VOLUME.strtolower($projectId));
    }

    /**
     * How the check of the snapshot ended, with the findings in the files it is for. With changes it reads the whole
     * project and reports only on those. The closure is given how many files were read so far and how many there are, and
     * says whether the check goes on.
     *
     * @param  string  $projectId
     * @param  CheckoutSnapshot  $snapshot
     * @param  FilesToCheck  $files
     * @param  list<array{path: string, lines?: list<array{int, int}>}>  $changes  empty for the whole project
     * @param  Closure(int, int, Option<ScanStep>=): bool  $advance
     * @param  Option<MountSource>  $data  the plugin's folder in the project, where the report of a check of the whole
     *                                     project stays for its tools
     * @return ContainerResult
     */
    public function resultOf(
        string $projectId,
        CheckoutSnapshot $snapshot,
        FilesToCheck $files,
        array $changes,
        Closure $advance,
        Option $data = new None(),
    ): ContainerResult {
        $environment = new EnvironmentVariableBag()
            ->with('FOLDER', self::PROJECT_FOLDER)
            ->with('PROJECT', strtolower($projectId))
            ->with('XDG_CACHE_HOME', '/cache');

        if ($changes !== []) {
            foreach (PackedFiles::inPieces('CHANGES', PackedFiles::of($changes)) as $name => $piece) {
                $environment = $environment->with($name, $piece);
            }
        }

        $mounts = [
            MountSource::of(CheckoutSnapshotter::VOLUME)->folder($snapshot->folder)->readOnlyAt(self::PROJECT_FOLDER),
            self::memoryOf($projectId)->mountAt('/cache', false),
        ];

        foreach ($data as $folder) {
            $mounts[] = $folder->mountAt(PluginToolContainer::DATA_FOLDER, false);

            $environment = $environment->with('REPORT', PluginToolContainer::DATA_FOLDER.'/report.json');
        }

        $start = ContainerStart::shortLived(CodeCommandmentsChecker::IMAGE, $environment, $mounts)
            ->isolatedWithin(ContainerLimit::of(cores: $this->cores->now(), memory: self::MEMORY_GIGABYTES))
            ->withLogOf(self::LOG_MEGABYTES);

        $total = count(array_filter(array_keys($snapshot->files), $files->holds(...)));

        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)
            ->builtFrom(CodeCommandmentsChecker::DOCKERFILE)
            ->followedBy(fn (string $printed): bool => $this->advanced($printed, $total, $advance));

        return $this->containers->run($container);
    }

    /**
     * Gives the closure the stage the checker is on and how far it is; whether the scan goes on. Reading fills the first
     * half of the percentage the checker prints, and judging the second.
     *
     * @param  string  $printed
     * @param  int  $total
     * @param  Closure(int, int, Option<ScanStep>): bool  $advance
     * @return bool
     */
    private function advanced(string $printed, int $total, Closure $advance): bool
    {
        $percentage = $this->counter->percentageIn($printed)->getOrElse(0);
        $step = self::stepOf($printed, $percentage);
        $isJudging = $step->stage === ScanStage::Judging;

        $readPercentage = $isJudging ? 100 : $step->percentage;
        $files = intdiv($total * $readPercentage, 100);

        return $advance($files, $total, new Some($step));
    }

    /**
     * The stage the checker is on, by the line it prints as it starts to judge.
     */
    private static function stepOf(string $printed, int $percentage): ScanStep
    {
        if (str_contains($printed, self::JUDGING_LINE)) {
            return new ScanStep(ScanStage::Judging, 0);
        }

        return new ScanStep(ScanStage::Reading, min(100, $percentage * 2));
    }
}
