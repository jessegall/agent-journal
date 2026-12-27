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
use App\Engine\Shell\Dto\ProcessProgress;
use App\Engine\Shell\Progress\ProcessProgressReader;
use Closure;
use Domain\Plugins\Dto\CheckoutSnapshot;
use Domain\Plugins\Dto\FilesToCheck;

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

    public function __construct(private ShortLivedContainerRunner $containers, private ProcessProgressReader $progress) {}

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
     * @param  Closure(int, int): bool  $advance
     * @return ContainerResult
     */
    public function resultOf(
        string $projectId,
        CheckoutSnapshot $snapshot,
        FilesToCheck $files,
        array $changes,
        Closure $advance,
    ): ContainerResult {
        $environment = new EnvironmentVariableBag()
            ->with('FOLDER', "/snapshots/{$snapshot->folder}")
            ->with('XDG_CACHE_HOME', '/cache');

        if ($changes !== []) {
            foreach (PackedFiles::inPieces('CHANGES', PackedFiles::of($changes)) as $name => $piece) {
                $environment = $environment->with($name, $piece);
            }
        }

        $mounts = [
            MountSource::of(CheckoutSnapshotter::VOLUME)->readOnlyAt('/snapshots'),
            self::memoryOf($projectId)->mountAt('/cache', false),
        ];

        $start = ContainerStart::shortLived(CodeCommandmentsChecker::IMAGE, $environment, $mounts)
            ->isolatedWithin(ContainerLimit::of(cores: 1, memory: self::MEMORY_GIGABYTES))
            ->withLogOf(self::LOG_MEGABYTES);

        $total = count(array_filter(array_keys($snapshot->files), $files->holds(...)));

        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)
            ->builtFrom(CodeCommandmentsChecker::DOCKERFILE)
            ->followedBy(fn (string $printed): bool => $advance($this->readOf($printed, $total), $total));

        return $this->containers->run($container);
    }

    /**
     * How many of the files the checker is through, by how far it says it is.
     */
    private function readOf(string $printed, int $total): int
    {
        return $this->progress->progressIn($printed)
            ->map(static fn (ProcessProgress $progress): int => intdiv($total * $progress->percentage, 100))
            ->getOrElse(0);
    }
}
