<?php

declare(strict_types=1);

namespace Domain\Artifacts\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * The closed container the writers run in: it sees only the folder of its run, has no network and no right.
 */
final readonly class StillContainer
{
    private const string IMAGE = 'journal-still-screens';

    private const string DOCKERFILE = 'domain/Artifacts/still.Dockerfile';

    private const int MEMORY_LIMIT = 512 * 1024 * 1024;

    private const int SCREEN_SECONDS = 10;

    private const int START_SECONDS = 20;

    /**
     * How many programs the writer runs side by side, each with a core, as write.sh does.
     */
    private const int PROGRAMS_AT_ONCE = 2;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        #[Config('filesystems.disks.artifact-work.root')]
        private string $root,
        private Filesystem $files,
    ) {}

    /**
     * The folder the folders of the runs stand in.
     */
    public function root(): string
    {
        return $this->root;
    }

    /**
     * Whether a file, and no link, stands at the path and is no larger than the limit, as a writer that may not be
     * trusted left it.
     */
    public function isPlainFile(string $path, int $limit): bool
    {
        return $this->files->exists($path)
            && $this->files->type($path) === 'file'
            && $this->files->size($path) <= $limit;
    }

    /**
     * Runs the writer over `in` of the run, to `out`; false when the container could not be built or did not end well.
     *
     * @param  string  $run  the name of the folder of the run
     * @param  list<mixed>  $screens
     * @param  EnvironmentVariableBag  $environment  what the writer is told beside that
     * @return bool
     */
    public function runs(
        string $run,
        array $screens,
        EnvironmentVariableBag $environment = new EnvironmentVariableBag(),
    ): bool {
        $work = MountSource::of($this->root());

        $start = ContainerStart::shortLived(
            self::IMAGE,
            $environment->with('SCREENS', (string) count($screens)),
            [$work->folder($run.'/in')->readOnlyAt('/in'), $work->folder($run.'/out')->mountAt('/out', false)],
        )->isolatedWithin(ContainerLimit::ofBytes(self::PROGRAMS_AT_ONCE, self::MEMORY_LIMIT));

        $rounds = (int) ceil(count($screens) / self::PROGRAMS_AT_ONCE);
        $secondsLimit = $rounds * self::SCREEN_SECONDS + self::START_SECONDS;

        try {
            $result = $this->containers->run(
                new ShortLivedContainer($start, $secondsLimit)->builtFrom(self::DOCKERFILE),
            );
        } catch (ImageBuildFailed) {
            return false;
        }

        return $result->hasExitedWith(0);
    }
}
