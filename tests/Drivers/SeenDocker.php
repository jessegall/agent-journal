<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Data\ContainerUsageData;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Engine\Docker\Data\MountConfigData;
use App\Engine\Docker\Dto\Container;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ContainerState;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Docker\Dto\DockerUsage;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\ExecState;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Docker\Dto\ImageMachine;
use App\Engine\Docker\Dto\ImageSummary;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Dto\VolumeRemoval;
use App\Engine\Docker\Dto\VolumeReservation;
use App\Engine\Docker\Enums\MountType;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\ImageFetchFailed;
use App\Engine\Docker\ExecOutput;
use App\Engine\Docker\ImageSealReader;
use App\Engine\Docker\Support\ContainerDescriptor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Closure;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Str;
use LogicException;
use Override;
use RuntimeException;

/**
 * A Docker that keeps the images it was asked to build and the containers it was asked to start, for a test that checks
 * what a start asks of Docker; its containers print a recorded output and have exited, and every other call fails.
 */
final class SeenDocker implements DockerService
{
    /**
     * @var Option<Closure(): void>
     */
    private Option $onListing;

    /**
     * @param  Option<Closure(ContainerStart): void>  $onStart
     */
    public function __construct(private Option $onStart = new None())
    {
        $this->onListing = new None();
    }

    /**
     * Has the observer run each time the containers are listed from now on.
     *
     * @param  Closure(): void  $observe
     * @return void
     */
    public function observeListings(Closure $observe): void
    {
        $this->onListing = new Some($observe);
    }

    /**
     * Has the observer see each container from now on, as it is asked to start.
     *
     * @param  Closure(ContainerStart): void  $observe
     * @return void
     */
    public function observeStarts(Closure $observe): void
    {
        $this->onStart = new Some($observe);
    }

    /**
     * Whether nothing can connect to this Docker.
     */
    public bool $isAway = false;

    public bool $hasCpuShares = true;

    public bool $hasCpuQuota = true;

    public int $capacityReads = 0;

    /**
     * What Docker answers when it is asked to mount a folder it does not reach.
     */
    private const string MISSING_SOURCE = '{"message":"invalid mount config for type \\"bind\\": bind source path does not exist: /gone"}';

    /**
     * The images it was to get from outside, in order.
     *
     * @var list<string>
     */
    public array $fetchedImages = [];

    /**
     * Whether it can get those images.
     */
    public bool $holdsFetchedImages = true;

    /**
     * What every container printed, played from a recording; its driver has exited.
     */
    public string $output = '';

    /**
     * What each container printed, in the order they were started, in place of the output every container prints.
     *
     * @var list<string>
     */
    public array $containerOutputs = [];

    /**
     * How each container ended, in the order they were started, in place of the exit code every container ends with.
     *
     * @var list<int>
     */
    public array $containerExitCodes = [];

    /**
     * How the command of a container ended.
     */
    public int $exitCode = 0;

    /**
     * What every container printed as its errors.
     */
    public string $errors = '';

    /**
     * The places, in the order they were started and from 0, of the containers that ran out of memory.
     *
     * @var list<int>
     */
    public array $containersOutOfMemory = [];

    /**
     * The ids of the containers this Docker refuses to remove.
     *
     * @var list<string>
     */
    public array $containersInUse = [];

    /**
     * Whether a wait for a container runs out of time while the container still runs.
     */
    public bool $isStillRunning = false;

    /**
     * The archive each container gives for a path; nothing stands at any other one.
     *
     * @var array<string, string>
     */
    public array $archives = [];

    /**
     * The paths no container holds.
     *
     * @var list<string>
     */
    public array $lackedPaths = [];

    /**
     * Every volume this Docker holds.
     *
     * @var list<VolumeInspection>
     */
    public array $volumes = [];

    /**
     * How many bytes each volume holds, by its name.
     *
     * @var array<string, int>
     */
    public array $volumeSizes = [];

    /**
     * How many bytes its build cache takes.
     */
    public int $buildCacheBytes = 0;

    public int $protectedBuildCacheBytes = 0;

    /**
     * How often it was asked what it keeps.
     */
    public int $usageReads = 0;

    /**
     * How often the volumes were measured.
     */
    public int $volumeMeasurements = 0;

    /**
     * The names of the volumes deleted, in order.
     *
     * @var list<string>
     */
    public array $removedVolumes = [];

    /**
     * The names of the volumes a container has mounted.
     *
     * @var list<string>
     */
    public array $volumesInUse = [];

    /**
     * The names of the volumes this Docker refuses to delete.
     *
     * @var list<string>
     */
    public array $refusedVolumes = [];

    /**
     * The folders this Docker does not reach, which it refuses to mount.
     *
     * @var list<string>
     */
    public array $missingSources = [];

    /**
     * The images Docker cannot build.
     *
     * @var list<string>
     */
    public array $brokenImages = [];

    /**
     * Whether every build fails, as on a machine without a network.
     */
    public bool $failsBuilds = false;

    /**
     * @var list<DockerImage>
     */
    public array $builtImages = [];

    /**
     * The environment variables each image has, by its id.
     *
     * @var array<string, list<string>>
     */
    public array $imageVariables = [];

    /**
     * The user each image starts as, by its id; one the stand-in was not told of starts as the agent's.
     *
     * @var array<string, string>
     */
    public array $imageUsers = [];

    /**
     * More settings each image has, by its id, such as a health check.
     *
     * @var array<string, array<string, mixed>>
     */
    public array $imageSettings = [];

    /**
     * Whether the lines of each image built from here on change what starts it, which its seal covers.
     */
    public bool $changesStart = false;

    /**
     * The ids of the images whose start was changed.
     *
     * @var list<string>
     */
    private array $changedStarts = [];

    /**
     * The labels each built image has, by its id, as its recipe gives them.
     *
     * @var array<string, array<string, string>>
     */
    public array $imageLabels = [];

    /**
     * The text of each file a container of this Docker holds, by its path.
     *
     * @var array<string, string>
     */
    public array $files = [];

    /**
     * The paths of the files asked for, in order.
     *
     * @var list<string>
     */
    public array $readFiles = [];

    /**
     * Every image this Docker lists.
     *
     * @var list<ImageListing>
     */
    public array $listedImages = [];

    /**
     * The tags, digest names and ids removed, in order.
     *
     * @var list<string>
     */
    public array $removedImages = [];

    /**
     * The names this Docker refuses to remove.
     *
     * @var list<string>
     */
    public array $imagesInUse = [];

    /**
     * The ceilings the build cache was trimmed to, in order.
     *
     * @var list<int>
     */
    public array $buildCacheCeilings = [];

    /**
     * How many bytes a trim of the build cache gives back.
     */
    public int $buildCacheFreed = 0;

    /**
     * The id of each image Docker holds, by its tag; a test may point a tag at other bytes.
     *
     * @var array<string, string>
     */
    public array $heldImages = [];

    /**
     * Whether no connection to it can be made, so looking up containers fails.
     */
    public bool $isUnreachable = false;

    /**
     * How often Docker was asked for all its containers.
     */
    public int $containerListings = 0;

    /**
     * How often Docker was asked for one container.
     */
    public int $inspectionCount = 0;

    /**
     * The ids of the containers that were killed.
     *
     * @var list<string>
     */
    public array $killedContainers = [];

    /**
     * @var list<ContainerStart>
     */
    public array $startedContainers = [];

    /**
     * How many seconds each container was waited for at most, in the order in which they started.
     *
     * @var list<int>
     */
    public array $waitLimits = [];

    /**
     * @var list<string>
     */
    public array $removedContainers = [];

    /**
     * How many programs run in each container; the two that keep it open when nothing works there.
     */
    public int $programCount = 2;

    /**
     * The containers Docker gives no count of programs for, by their id.
     *
     * @var list<string>
     */
    public array $unansweringContainers = [];

    /**
     * Each exec made, by the container it runs in.
     *
     * @var list<array{containerId: string, start: ExecStart}>
     */
    public array $execs = [];

    /**
     * Runs a command that goes on in a container by itself, for a test that needs it to run.
     *
     * @var Closure(ExecStart): (int|void)|null
     */
    public Closure|null $detachedRunner = null;

    /**
     * The exit code of each command that ran to its end at once, by the id of its exec.
     *
     * @var array<string, int>
     */
    private array $execExitCodes = [];

    /**
     * What happens while an image is built, such as a worker that is told to stop; nothing by default.
     *
     * @var Closure(): void|null
     */
    public Closure|null $duringBuild = null;

    /**
     * The containers still there, by name, as Docker would report them.
     *
     * @var array<string, ContainerInspection>
     */
    private array $kept = [];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function buildImage(DockerImage $image): void
    {
        if (in_array($image->name(), $this->brokenImages, true)) {
            throw ImageBuildFailed::unfinished($image->name());
        }

        $this->builtImages[] = $image;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function buildWithOutput(DockerImage $image, CarbonImmutable $deadline, Closure $receive): void
    {
        if ($this->duringBuild !== null) {
            ($this->duringBuild)();
        }

        $receive();

        if ($this->failsBuilds) {
            throw ImageBuildFailed::unfinished($image->name());
        }

        $this->builtImages[] = $image;

        $id = 'sha256:'.hash('sha256', $image->name());
        $this->heldImages[$image->name()] = $id;
        $this->imageLabels[$id] = [...$this->inheritedLabelsOf($image), ...self::labelsOf($image)];

        $this->imageUsers[$id] = self::userOf($image);

        if ($this->changesStart && str_contains((string) file_get_contents($image->dockerfile()), ' AS journal')) {
            $this->changedStarts[] = $id;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inspectImage(string $reference): Option
    {
        $id = $this->heldImages[$reference] ?? (in_array($reference, $this->heldImages, true) ? $reference : null);

        return Option::fromValue($id)->map($this->inspectionOfImage(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeImageTag(string $tag): void
    {
        if (in_array($tag, $this->imagesInUse, true)) {
            throw new RuntimeException('The image is in use.');
        }

        $this->removedImages[] = $tag;

        $this->listedImages = array_values(array_filter(
            $this->listedImages,
            static fn (ImageListing $image): bool => $image->id !== $tag && ! in_array($tag, $image->names(), true),
        ));

        unset($this->heldImages[$tag]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileOf(string $containerId, string $path): Option
    {
        $this->readFiles[] = $path;

        return Option::fromArraysValue($this->files, $path);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function images(): array
    {
        $this->assertReachable();

        return $this->listedImages;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pruneBuildCache(int $keepBytes): int
    {
        $this->buildCacheCeilings[] = $keepBytes;

        $this->buildCacheBytes = max(0, $this->buildCacheBytes - $this->buildCacheFreed);

        return $this->buildCacheFreed;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function imagesOf(string $repository): array
    {
        $images = [];

        foreach ($this->heldImages as $tag => $id) {
            if (str_starts_with($tag, "{$repository}:")) {
                $images[] = new ImageSummary($id, [$tag]);
            }
        }

        return $images;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function imageMachine(): ImageMachine
    {
        if ($this->isAway) {
            $cause = new ConnectException('Failed to connect', new Request('GET', 'http://docker/info'));

            throw new ConnectionException($cause->getMessage(), previous: $cause);
        }

        $recordedDetails = file_get_contents(base_path('tests/Recordings/DockerApi/info.json'));

        return ImageMachine::from(json_decode((string) $recordedDetails, true, flags: JSON_THROW_ON_ERROR));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function boundedLogs(string $containerId, Closure $receive): void
    {
        $receive($this->outputOf($containerId));
    }

    /**
     * Keeps the container started last as one made before its starts named the label.
     */
    public function keepWithoutLabel(string $label): void
    {
        $start = $this->startedContainers[count($this->startedContainers) - 1];
        $earlier = $start->withoutLabels($label, ContainerDescriptor::LABEL)->withDigestLabel();
        $id = 'container-'.count($this->startedContainers);

        $this->kept[$start->name] = self::inspectionOf($id, $earlier, false);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startContainer(ContainerStart $start): Container
    {
        $this->startedContainers[] = $start;
        $id = 'container-'.count($this->startedContainers);

        foreach ($this->onStart as $observe) {
            $observe($start);
        }

        $isOutOfMemory = in_array(self::startIndexOf($id), $this->containersOutOfMemory, true);

        $this->kept[$start->name] = self::inspectionOf($id, $start, $isOutOfMemory);

        return new Container($id, $start->name);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function stopContainer(string $containerId, int $graceSeconds): void {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeContainer(string $containerId): void
    {
        if (in_array($containerId, $this->containersInUse, true)) {
            throw new RuntimeException('The container is in use.');
        }

        $this->removedContainers[] = $containerId;

        $this->kept = array_filter(
            $this->kept,
            static fn (ContainerInspection $kept): bool => $kept->id !== $containerId,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function hasImage(string $name): bool
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fetchImage(string $reference, int $seconds): void
    {
        $this->fetchedImages[] = $reference;

        if (! $this->holdsFetchedImages) {
            throw ImageFetchFailed::unfinished($reference);
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withTemporaryContainer(ContainerStart $start, Closure $work): mixed
    {
        $sources = self::sourcesOf($start->mounts);

        if (array_intersect($sources, $this->missingSources) !== []) {
            throw new RequestException(new Response(new Psr7\Response(400, body: self::MISSING_SOURCE)));
        }

        $container = $this->startContainer($start);
        $returned = $work($container);

        $this->removeContainer($container->id);

        return $returned;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function archiveOf(string $containerId, string $path): Option
    {
        return Option::fromValue($this->archives[$path] ?? null)->map(Utils::streamFor(...));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function entryOf(string $containerId, string $path): Option
    {
        if (in_array($path, $this->lackedPaths, true)) {
            return new None();
        }

        return $this->archiveOf($containerId, $path)->orElse(new Some(Utils::streamFor(self::emptyEntry())));
    }

    /**
     * An archive of one empty file.
     */
    private static function emptyEntry(): string
    {
        $header = str_pad('entry', 100, "\0")."0000755\0".str_repeat("0000000\0", 2).str_repeat("00000000000\0", 2)
            .str_repeat(' ', 8).'0';

        return str_pad($header, 512, "\0").str_repeat("\0", 1024);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withCreatedContainer(ContainerStart $start, Closure $work): mixed
    {
        return $work('created-container');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inspectNamed(string $name): Option
    {
        $this->inspectionCount++;

        $this->assertReachable();

        // Docker takes the id of a container in the place of its name.
        $byId = array_find($this->kept, static fn (ContainerInspection $kept): bool => $kept->id === $name);

        return Option::fromArraysValue($this->kept, $name)->orElse(Option::fromValue($byId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function startCreated(string $containerId): void
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containers(): array
    {
        $this->containerListings++;

        foreach ($this->onListing as $observe) {
            $observe();
        }

        $this->assertReachable();

        $summaries = [];

        foreach ($this->kept as $name => $kept) {
            $summaries[] = ContainerSummary::from([
                'Id' => $kept->id,
                'Names' => ["/{$name}"],
                'Image' => $kept->config->image,
                'State' => $kept->state->status,
                'Status' => $kept->state->status,
                'Created' => $kept->startedAt()->getTimestamp(),
                'Labels' => $kept->config->labels,
                'ImageID' => $this->heldImages[$kept->config->image] ?? $kept->config->image,
                'Mounts' => $kept->mounts,
            ]);
        }

        return $summaries;
    }

    /**
     * Ends the container now, as Docker reports it once its command is over.
     */
    public function endContainer(string $name): void
    {
        $kept = $this->kept[$name];

        $state = ContainerState::from([
            'Running' => false,
            'ExitCode' => 0,
            'Status' => 'exited',
            'StartedAt' => $kept->state->startedAt,
            'FinishedAt' => CarbonImmutable::now()->toIso8601ZuluString(),
        ]);

        $this->kept[$name] = new ContainerInspection($kept->id, $state, $kept->config, $kept->mounts);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumes(string $installationId): array
    {
        $isOfInstallation = static fn (VolumeInspection $volume): bool => $volume->isOfInstallation($installationId);

        return array_values(array_filter($this->volumes, $isOfInstallation));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function usage(): DockerUsage
    {
        $this->assertReachable();
        $this->usageReads++;

        $layers = array_sum(array_map(static fn (ImageListing $image): int => $image->size, $this->listedImages));

        $unused = array_keys($this->volumeSizes);
        $clearable = max(0, $this->buildCacheBytes - $this->protectedBuildCacheBytes);

        return new DockerUsage(
            $layers,
            $this->listedImages,
            $this->buildCacheBytes,
            $this->volumeSizes,
            $clearable,
            $unused,
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumeSizes(): array
    {
        $this->volumeMeasurements++;

        return $this->volumeSizes;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumesOfOthers(string $installationId): array
    {
        // Docker gives only the volumes that carry the label, whatever it says.
        $isForeign = static fn (VolumeInspection $volume): bool => array_key_exists(
            VolumeLabel::Installation->value,
            $volume->labels,
        ) && ! $volume->isOfInstallation($installationId);

        return array_values(array_filter($this->volumes, $isForeign));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function volumesNamed(string $prefix): array
    {
        $isNamed = static fn (VolumeInspection $volume): bool => str_starts_with($volume->name, $prefix);

        return array_values(array_filter($this->volumes, $isNamed));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function ensureVolume(VolumeReservation $reservation): VolumeInspection
    {
        $volume = $this->inspectVolume($reservation->name())->getOrCall(
            fn (): VolumeInspection => $this->madeVolume($reservation),
        );

        $reservation->assertMade($volume);

        return $volume;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function inspectVolume(string $name): Option
    {
        $found = array_find($this->volumes, static fn (VolumeInspection $volume): bool => $volume->name === $name);

        return Option::fromValue($found);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isVolumeInUse(string $name): bool
    {
        return in_array($name, $this->volumesInUse, true);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function removeVolume(VolumeRemoval $removal): void
    {
        foreach ($this->inspectVolume($removal->volume->name) as $found) {
            $removal->assertSame($found);

            if (in_array($found->name, $this->refusedVolumes, true)) {
                throw new RuntimeException('volume is in use');
            }

            $this->removedVolumes[] = $found->name;

            $this->volumes = array_values(
                array_filter($this->volumes, static fn (VolumeInspection $volume): bool => $volume !== $found),
            );
        }
    }

    /**
     * A new volume for the reservation, kept as Docker keeps it.
     */
    private function madeVolume(VolumeReservation $reservation): VolumeInspection
    {
        $volume = new VolumeInspection($reservation->name(), '2026-12-13T10:00:00Z', $reservation->labels());

        $this->volumes[] = $volume;

        return $volume;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function recentLogsOf(string $containerId, int $lineLimit): string
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isRunning(string $containerId): bool
    {
        return $this->isStillRunning;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function killContainer(string $containerId): void
    {
        $this->killedContainers[] = $containerId;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function outputOf(string $containerId): string
    {
        return $this->containerOutputs[self::startIndexOf($containerId)] ?? $this->output;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function standardOutputOf(string $containerId): string
    {
        return $this->outputOf($containerId);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function errorsOf(string $containerId): string
    {
        return $this->errors;
    }

    /**
     * The place of the container among those started, from 0.
     */
    private static function startIndexOf(string $containerId): int
    {
        return (int) Str::after($containerId, 'container-') - 1;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function waitForExit(string $containerId, int $seconds): int
    {
        $this->waitLimits[] = $seconds;

        if ($this->isStillRunning) {
            throw new ConnectionException('cURL error 28: Operation timed out');
        }

        return $this->containerExitCodes[self::startIndexOf($containerId)] ?? $this->exitCode;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function exitCodeOf(string $containerId): Option
    {
        return Option::when(! $this->isStillRunning, $this->exitCode);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function createExec(string $containerId, ExecStart $start): string
    {
        $this->execs[] = [
            'containerId' => $containerId,
            'start' => $start,
        ];

        return 'exec-'.count($this->execs);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function streamExec(string $execId): ExecOutput
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function runDetachedExec(string $execId): void
    {
        if ($this->detachedRunner !== null) {
            $exitCode = ($this->detachedRunner)(array_last($this->execs)['start']);

            if (is_int($exitCode)) {
                $this->execExitCodes[$execId] = $exitCode;
            }
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function execState(string $execId): ExecState
    {
        if (! array_key_exists($execId, $this->execExitCodes)) {
            throw self::notMade(__FUNCTION__);
        }

        return new ExecState(isRunning: false, exitCode: new Some($this->execExitCodes[$execId]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function programCountOf(string $containerId, string $leftOut): int
    {
        if (in_array($containerId, $this->unansweringContainers, true)) {
            throw new ConnectionException('Failed to connect to docker');
        }

        return $this->programCount;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function containerUsage(string $containerId): ContainerUsageData
    {
        throw self::notMade(__FUNCTION__);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function machineCapacity(): MachineCapacityData
    {
        $this->capacityReads++;

        return MachineCapacityData::from([
            'NCPU' => 8,
            'MemTotal' => 8_000_000_000,
            'CPUShares' => $this->hasCpuShares,
            'CpuCfsQuota' => $this->hasCpuQuota,
        ]);
    }

    /**
     * The labels of the images the recipe of the image starts from.
     *
     * @param  DockerImage  $image
     * @return array<string, string>
     */
    private function inheritedLabelsOf(DockerImage $image): array
    {
        $recipe = $image->dockerfile();

        preg_match_all('/^FROM (\S+)/m', is_file($recipe) ? (string) file_get_contents($recipe) : '', $found);

        $labels = [];

        foreach ($found[1] as $reference) {
            $labels = [...$labels, ...($this->imageLabels[$this->heldImages[$reference] ?? $reference] ?? [])];
        }

        return $labels;
    }

    /**
     * The labels the recipe of the image writes, none for a recipe that is not on disk.
     *
     * @param  DockerImage  $image
     * @return array<string, string>
     */
    private static function labelsOf(DockerImage $image): array
    {
        $recipe = $image->dockerfile();

        preg_match_all('/^LABEL ([\w.-]+)="([^"]*)"$/m', is_file($recipe) ? (string) file_get_contents($recipe) : '', $found);

        return array_combine($found[1], $found[2]);
    }

    /**
     * The user the last line of the recipe that names one gives; the agent's for a recipe that names none or is not on
     * disk.
     */
    private static function userOf(DockerImage $image): string
    {
        $recipe = $image->dockerfile();

        preg_match_all('/^USER (\S+)$/m', is_file($recipe) ? (string) file_get_contents($recipe) : '', $found);

        return array_last($found[1]) ?? ImageSealReader::AGENT_USER;
    }

    /**
     * An image of this machine's platform with the id.
     */
    private function inspectionOfImage(string $id): ImageInspection
    {
        return ImageInspection::from([
            'Id' => $id,
            'Os' => 'linux',
            'Architecture' => 'arm64',
            'Config' => [
                ...$this->imageSettings[$id] ?? [],
                'Labels' => $this->imageLabels[$id] ?? [],
                'User' => $this->imageUsers[$id] ?? ImageSealReader::AGENT_USER,
                'Env' => $this->imageVariables[$id] ?? [],
                'Entrypoint' => in_array($id, $this->changedStarts, true) ? ['/tmp/other'] : [],
            ],
            'RootFS' => [],
        ]);
    }

    /**
     * Holds a container of the name that ended with the exit code, as one a crash left behind; its id is its name.
     */
    public function keepExited(string $name, int $exitCode): void
    {
        $state = [
            'Status' => 'exited',
            'Running' => false,
            'ExitCode' => $exitCode,
            'StartedAt' => CarbonImmutable::now()->subMinute()->toIso8601ZuluString(),
            'FinishedAt' => CarbonImmutable::now()->toIso8601ZuluString(),
        ];

        $this->kept[$name] = ContainerInspection::from([
            'Id' => $name,
            'State' => $state,
            'Config' => ['Image' => 'journal-git-clone'],
        ]);
    }

    /**
     * The running container a start made, as Docker reports it.
     */
    private static function inspectionOf(
        string $containerId,
        ContainerStart $start,
        bool $isOutOfMemory,
    ): ContainerInspection {
        $mounts = array_map(self::reportedMountOf(...), $start->mounts);
        $configuredMounts = array_map(self::configuredMountOf(...), $start->mounts);

        $config = [
            'Image' => $start->image,
            'Cmd' => $start->command,
            'WorkingDir' => (string) $start->workingFolder->getOrElse(null),
            'Labels' => $start->labels,
        ];

        $startedAt = CarbonImmutable::now()->toIso8601ZuluString();

        $state = [
            'Running' => true,
            'ExitCode' => 0,
            'Status' => 'running',
            'StartedAt' => $startedAt,
            'OOMKilled' => $isOutOfMemory,
        ];

        return ContainerInspection::from([
            'Id' => $containerId,
            'Image' => $start->image,
            'State' => $state,
            'Config' => $config,
            'Mounts' => $mounts,
            'HostConfig' => [
                'Mounts' => $configuredMounts,
                'Annotations' => $start->annotations,
            ],
        ]);
    }

    /**
     * The sources of the mounts that have one; a tmpfs has none.
     *
     * @param  list<Mount>  $mounts
     * @return list<string>
     */
    private static function sourcesOf(array $mounts): array
    {
        $sources = [];

        foreach ($mounts as $mount) {
            if ($mount->source->isDefined()) {
                $sources[] = $mount->source->get();
            }
        }

        return $sources;
    }

    /**
     * A mount as Docker reports it: a volume by its name, a bind by its source.
     *
     * @param  Mount  $mount
     * @return array<string, mixed>
     */
    private static function reportedMountOf(Mount $mount): array
    {
        $sourceKey = $mount->type->is(MountType::Volume) ? 'Name' : 'Source';

        return [
            'Type' => $mount->type->value,
            $sourceKey => $mount->source->getOrElse(null),
            'Destination' => $mount->target,
            'RW' => ! $mount->isReadOnly,
        ];
    }

    /**
     * A mount as Docker keeps it in the container's host configuration, with its options.
     *
     * @param  Mount  $mount
     * @return array<string, mixed>
     */
    private static function configuredMountOf(Mount $mount): array
    {
        return MountConfigData::fromMount($mount)->toArray();
    }

    /**
     * @param  string  $call
     * @return LogicException
     */
    private static function notMade(string $call): LogicException
    {
        return new LogicException("A launch makes no {$call} call.");
    }

    /**
     * Fails as the HTTP client does when no connection can be made.
     */
    private function assertReachable(): void
    {
        if ($this->isUnreachable) {
            throw new ConnectionException('Failed to connect to docker');
        }
    }
}
