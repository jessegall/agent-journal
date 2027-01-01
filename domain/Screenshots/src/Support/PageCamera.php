<?php

declare(strict_types=1);

namespace Domain\Screenshots\Support;

use App\Engine\Attributes\RawData;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Screenshots\Data\PageReportData;
use Domain\Screenshots\Dto\Picture;
use Domain\Screenshots\Dto\Shot;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Takes several pictures in an offline browser, with a gate on the agent's network for address requests.
 */
#[RawData('the run\'s own notes beside its pictures, written and read here alone')]
final readonly class PageCamera
{
    private const int MEMORY_LIMIT = 768 * 1024 * 1024;

    private const int GATE_MEMORY_LIMIT = 64 * 1024 * 1024;

    /**
     * The seconds a page gets to load before the picture is taken as it is.
     */
    private const int LOAD_SECONDS = 6;

    private const int HEIGHT_LIMIT = 4000;

    /**
     * The seconds a whole run gets, however many pictures it takes.
     */
    private const int RUN_SECONDS = 45;

    /**
     * The most of what the container prints that Docker keeps, in megabytes.
     */
    private const int LOG_MEGABYTES = 24;

    /**
     * After how many seconds a run nobody collected is removed.
     */
    private const int KEPT_SECONDS = 3600;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private DockerService $docker,
        #[Config('filesystems.disks.screenshot-work.root')]
        private string $root,
        private Filesystem $files,
    ) {}

    /**
     * Writes what a container reads of a new run, and gives the name of the run.
     *
     * @param  list<Shot>  $shots
     * @return string
     */
    public function prepare(array $shots): string
    {
        $this->removeOldRuns();

        $run = (string) Str::ulid();
        $folder = "{$this->root}/{$run}/in";

        $this->files->ensureDirectoryExists($folder);

        $job = [
            'loadSeconds' => self::LOAD_SECONDS,
            'heightLimit' => self::HEIGHT_LIMIT,
            'sideLimit' => ContainerAnswer::SIDE_LIMIT,
            'shots' => [],
        ];

        foreach ($shots as $number => $shot) {
            $target = [];

            if ($shot->networkOf->isDefined()) {
                $target = ['address' => $shot->content];
            } else {
                $this->files->put("{$folder}/{$number}.html", $shot->content);
            }

            $job['shots'][] = [
                ...$target,
                'width' => $shot->width,
                'height' => $shot->height,
                'isDark' => $shot->isDark,
                'element' => $shot->element->getOrElse(null),
            ];
        }

        $this->files->put("{$folder}/job.json", json_encode($job, JSON_THROW_ON_ERROR));

        return $run;
    }

    /**
     * Runs the browser over a prepared run and keeps what came of each shot.
     *
     * @param  string  $run
     * @param  list<string>  $names  the name of each shot
     * @param  string  $imageId
     * @param  string  $actorId  whose container an address is read from
     * @param  Option<string>  $networkOf
     * @return void
     */
    public function shoot(
        string $run,
        array $names,
        string $imageId,
        string $actorId,
        Option $networkOf = new None(),
    ): void {
        $lines = [];

        // The container named for an address is looked at again, as it may have gone or changed since the call.
        $isAllowed = $networkOf->map(fn (string $id): bool => $this->isContainerOf($id, $actorId))->getOrElse(true);

        if ($isAllowed) {
            $lines = explode("\n", $this->printedBy($run, $imageId, $networkOf));
        }

        $this->keep($run, $names, new ContainerAnswer($lines));
    }

    /**
     * Whether the run is over, so its pictures can be collected.
     */
    public function isDone(string $run): bool
    {
        return $this->files->exists("{$this->root}/{$run}/done.json");
    }

    /**
     * Whether the run is still there, done or not.
     */
    public function isKept(string $run): bool
    {
        return $this->files->isDirectory("{$this->root}/{$run}");
    }

    /**
     * The pictures of a run that is over; its folder goes.
     *
     * @param  string  $run
     * @return list<Picture>
     */
    public function collect(string $run): array
    {
        $folder = "{$this->root}/{$run}";
        $done = json_decode($this->files->get("{$folder}/done.json"), true, flags: JSON_THROW_ON_ERROR);

        try {
            $pictures = [];

            foreach ($done as $number => $shot) {
                $png = Option::when($shot['isTaken'], fn (): string => $this->files->get("{$folder}/{$number}.png"));

                $pictures[] = new Picture($shot['name'], $png, $shot['problems'], $shot['pageSays']);
            }

            return $pictures;
        } finally {
            $this->files->deleteDirectory($folder);
        }
    }

    /**
     * What the container printed for the run, as far as it came within its time.
     *
     * @param  string  $run
     * @param  string  $imageId
     * @param  Option<string>  $networkOf
     * @return string
     */
    private function printedBy(string $run, string $imageId, Option $networkOf = new None()): string
    {
        $work = MountSource::of($this->root);
        $input = $work->folder("{$run}/in")->readOnlyAt('/in');
        $name = BrowserImage::NAME.'-'.Str::lower($run);
        $environment = new EnvironmentVariableBag()->with('HOME', '/tmp');
        $mounts = [$input];

        foreach ($networkOf as $containerId) {
            $socketFolder = "{$run}/gate";
            $this->files->ensureDirectoryExists("{$this->root}/{$socketFolder}", 0777);
            $this->files->chmod("{$this->root}/{$socketFolder}", 0777);
            $socket = $work->folder($socketFolder);
            $gateMounts = [$input, $socket->mountAt('/gate', false)];
            $gate = ContainerStart::shortLived($imageId, $environment, $gateMounts)
                ->named("{$name}-gate")
                ->withEntrypoint(['/usr/bin/php', '-n', '/opt/screenshots/gate.php'])
                ->withCommand(['/in/job.json', '/gate/proxy.sock'])
                ->isolatedWithin(ContainerLimit::ofBytes(1, self::GATE_MEMORY_LIMIT))
                ->sharingNetworkOf($containerId);
            $mounts[] = $socket->readOnlyAt('/gate');
        }

        $start = ContainerStart::shortLived($imageId, $environment, $mounts)
            ->named($name)
            ->isolatedWithin(ContainerLimit::ofBytes(1, self::MEMORY_LIMIT))
            ->withLogOf(self::LOG_MEGABYTES);
        $browser = new ShortLivedContainer($start, self::RUN_SECONDS);

        if (isset($gate)) {
            return $this->docker->withTemporaryContainer($gate, fn (): string => $this->browserOutput($browser));
        }

        return $this->browserOutput($browser);
    }

    /**
     * The browser's output within the time allowed for its shots.
     */
    private function browserOutput(ShortLivedContainer $browser): string
    {
        return $this->containers->run($browser)->output;
    }

    /**
     * Whether the container of the id still runs and is the actor's.
     */
    private function isContainerOf(string $containerId, string $actorId): bool
    {
        return $this->docker->inspectNamed($containerId)
            ->filter(static fn (ContainerInspection $found): bool => $found->isRunning()
                && $found->hasLabel(ContainerStart::ACTOR_LABEL, $actorId))
            ->isDefined();
    }

    /**
     * Writes each picture that may be given, and last the notes that say the run is over.
     *
     * @param  string  $run
     * @param  list<string>  $names
     * @param  ContainerAnswer  $answer
     */
    private function keep(string $run, array $names, ContainerAnswer $answer): void
    {
        $folder = "{$this->root}/{$run}";
        $done = [];

        foreach ($names as $number => $name) {
            $png = $answer->pictureOf($number);
            $report = $answer->reportOf($number);

            foreach ($png as $bytes) {
                $this->files->put("{$folder}/{$number}.png", $bytes);
            }

            $done[] = [
                'name' => $name,
                'isTaken' => $png->isDefined(),
                'problems' => $this->problemsOf($report, $png->isDefined()),
                'pageSays' => $this->wordsOf($report),
            ];
        }

        $this->files->put("{$folder}/done.tmp", json_encode($done, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE));

        $this->files->move("{$folder}/done.tmp", "{$folder}/done.json");
    }

    /**
     * Removes the runs that were never collected.
     */
    private function removeOldRuns(): void
    {
        $this->files->ensureDirectoryExists($this->root);

        foreach ($this->files->directories($this->root) as $folder) {
            if ($this->files->lastModified($folder) < time() - self::KEPT_SECONDS) {
                $this->files->deleteDirectory($folder);
            }
        }
    }

    /**
     * What the journal says went wrong with the shot.
     *
     * @param  PageReportData  $report
     * @param  bool  $isTaken
     * @return list<string>
     */
    private function problemsOf(PageReportData $report, bool $isTaken): array
    {
        $problems = [];

        if (! $isTaken) {
            $problems[] = __('screenshots.mcp.tools.create.problem.not_taken');
        }

        if ($report->isRefused) {
            $problems[] = __('screenshots.mcp.tools.create.problem.refused');
        }

        if ($report->isTooLarge) {
            $side = ['side' => ContainerAnswer::SIDE_LIMIT];

            $problems[] = __('screenshots.mcp.tools.create.problem.too_large', $side);
        }

        if ($report->status >= 400) {
            $problems[] = __('screenshots.mcp.tools.create.problem.status', ['status' => $report->status]);
        }

        if ($report->isLoading) {
            $seconds = ['seconds' => self::LOAD_SECONDS];

            $problems[] = __('screenshots.mcp.tools.create.problem.still_loading', $seconds);
        }

        if ($report->isCut) {
            $problems[] = __('screenshots.mcp.tools.create.problem.cut', ['height' => self::HEIGHT_LIMIT]);
        }

        if ($report->isElementMissing) {
            $problems[] = __('screenshots.mcp.tools.create.problem.no_element');
        }

        return $problems;
    }

    /**
     * What the page itself wrote or asked for, which is kept apart from what the journal says.
     *
     * @param  PageReportData  $report
     * @return list<string>
     */
    private function wordsOf(PageReportData $report): array
    {
        $words = [];

        foreach ($report->console as $line) {
            $words[] = __('screenshots.mcp.tools.create.problem.console', ['line' => $line]);
        }

        foreach ($report->unloaded as $address) {
            $words[] = __('screenshots.mcp.tools.create.problem.unloaded', ['address' => $address]);
        }

        return $words;
    }
}
