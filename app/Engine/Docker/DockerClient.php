<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerImage;
use App\Engine\Docker\Data\ContainerConfigData;
use App\Engine\Docker\Data\ContainerUsageData;
use App\Engine\Docker\Data\ExecConfigData;
use App\Engine\Docker\Data\ExecStartConfigData;
use App\Engine\Docker\Data\MachineCapacityData;
use App\Engine\Docker\Dto\BuildStep;
use App\Engine\Docker\Dto\ContainerInspection;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ContainerSummary;
use App\Engine\Docker\Dto\DockerUsage;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ExecStart;
use App\Engine\Docker\Dto\ExecState;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Docker\Dto\ImageListing;
use App\Engine\Docker\Dto\ImageMachine;
use App\Engine\Docker\Dto\ImageSummary;
use App\Engine\Docker\Dto\VolumeInspection;
use App\Engine\Docker\Enums\VolumeLabel;
use App\Engine\Docker\Exceptions\ExecStreamFailed;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Docker\Exceptions\ImageFetchFailed;
use App\Engine\Docker\Exceptions\IncompleteDockerReply;
use App\Engine\Docker\Support\BoundedSink;
use App\Engine\Docker\Support\BuildLineReader;
use App\Engine\Docker\Support\ContainerDescriptor;
use App\Engine\Docker\Support\DockerLogText;
use App\Engine\Docker\Support\TarFile;
use App\Engine\Files\Contracts\TemporaryFolderSource;
use App\Engine\Files\Dto\TemporaryFolder;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Settings\Contracts\InstallationId;
use Carbon\CarbonImmutable;
use Closure;
use Generator;
use GuzzleHttp\Handler\CurlMultiHandler;
use GuzzleHttp\Psr7\BufferStream;
use GuzzleHttp\Psr7\LazyOpenStream;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;
use PharData;
use Psr\Http\Message\StreamInterface;

/**
 * The Docker Engine API on the agent daemon's socket: one method for each endpoint the journal calls, which builds the
 * request, sends it and returns Docker's response.
 */
final readonly class DockerClient implements TemporaryFolderSource
{
    /**
     * The host name of a request's address, which the socket stands in for.
     */
    public const string HOST = 'docker';

    /**
     * Counts the programs, without the counting shell and those whose command holds the word given; no program of its
     * own, and an exit code holds no more than 255.
     */
    private const string PROGRAM_COUNTING = 'n=0; for f in /proc/[0-9]*/cmdline; do [ "$f" = "/proc/$$/cmdline" ] '
        .'&& continue; c=; { read -r c < "$f"; } 2>/dev/null; case $c in ""|*"$1"*) ;; *) n=$((n+1)) ;; esac; done; '
        .'[ "$n" -gt 200 ] && n=200; exit "$n"';

    private const int COUNT_SECOND_LIMIT = 10;

    /**
     * The longest a read of an attached output waits for bytes, so a silent command does not block its reader.
     */
    private const int READ_WAIT_SECOND_LIMIT = 1;

    /**
     * How long Docker may take to measure every volume.
     */
    private const int MEASURE_SECONDS = 840;

    /**
     * How long, in seconds, Docker may take to make a container, which it does late while the disk is busy.
     */
    private const int CREATE_SECONDS = 120;

    /**
     * How long, in seconds, Docker may take to clear its build cache.
     */
    private const int PRUNE_SECONDS = 300;

    /**
     * The most bytes the archive of one path of a container may hold.
     */
    private const int ARCHIVE_BYTE_LIMIT = 1024 * 1024 * 1024;

    /**
     * For how many seconds an archive may bring no byte before its transfer counts as stuck.
     */
    private const int SILENT_SECONDS = 60;

    /**
     * The bytes of an archive that hold the entry of the path itself.
     */
    private const int ENTRY_BYTE_LIMIT = 4096;

    /**
     * How often a container is asked for that a busy Docker did not make or start in time.
     */
    private const int MOST_TRIES = 3;

    /**
     * How often a container that is still being made is looked for.
     */
    private const int LOOKS_FOR_CONTAINER = 60;

    /**
     * The milliseconds between two of those looks.
     */
    private const int LOOK_MILLISECONDS = 1000;

    /**
     * The folder of the storage that holds what a build sends and answers.
     */
    private const string BUILDS_FOLDER = 'framework/docker-contexts';

    /**
     * The rights of a file an image shares with the journal: everybody reads it.
     */
    private const int SHARED_FILE_MODE = 0o644;

    /**
     * The longest line of a build's answer the journal reads.
     */
    private const int BUILD_LINE_BYTES_LIMIT = 1048576;

    public function __construct(
        private Factory $http,
        private Filesystem $files,
        private InstallationId $installation,
        #[Config('journal.docker.socket')]
        private string $socket,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function temporaryFolders(): array
    {
        return [TemporaryFolder::in(storage_path(self::BUILDS_FOLDER))];
    }

    /**
     * Builds the image from its Dockerfile with the Dockerfile's folder as the context before the deadline, and gives
     * each line of Docker's answer, which is written to a scratch file rather than held in memory. A build that fails
     * leaves no container of its steps behind.
     *
     * @param  DockerImage  $image
     * @param  CarbonImmutable  $deadline
     * @param  Closure(): void  $whileBuilding  called each second Docker builds; ends the build when it throws
     * @return Generator<int, BuildStep>
     *
     * @throws ImageBuildFailed when a line is longer than the journal reads, or the answer stops inside a line
     */
    public function buildSteps(DockerImage $image, CarbonImmutable $deadline, Closure $whileBuilding): Generator
    {
        $scratch = storage_path(self::BUILDS_FOLDER.'/'.Str::ulid());

        try {
            $body = $this->buildResponseBodyOf($image, $deadline, $scratch, $whileBuilding);
            $lines = new BuildLineReader($body, self::BUILD_LINE_BYTES_LIMIT);

            foreach ($lines->read() as $line) {
                yield from BuildStep::stepsOf($line);
            }

            if ($lines->wasCut()) {
                throw ImageBuildFailed::truncated($image->name());
            }
        } finally {
            $this->files->deleteDirectory($scratch);
        }
    }

    /**
     * Docker's answer to the build of the image, written to a file in the scratch folder and read from its start.
     *
     * @param  DockerImage  $image
     * @param  CarbonImmutable  $deadline
     * @param  string  $scratch
     * @param  Closure(): void  $whileBuilding
     * @return StreamInterface
     */
    private function buildResponseBodyOf(
        DockerImage $image,
        CarbonImmutable $deadline,
        string $scratch,
        Closure $whileBuilding,
    ): StreamInterface {
        $mark = VolumeLabel::markOf($this->installation->value());

        $query = [
            't' => $image->name(),
            'dockerfile' => $image->dockerfileName(),
            'forcerm' => 'true',
            'labels' => json_encode($mark, JSON_THROW_ON_ERROR),
        ];

        $seconds = max(1, (int) ceil(CarbonImmutable::now()->diffInSeconds($deadline)));
        $context = $this->contextIn($image, $scratch);

        $response = $this->endpoint()
            ->timeout($seconds)
            // PHP handles a signal only between its own lines, and curl gives it none while Docker is silent.
            ->withOptions(['progress' => $whileBuilding])
            ->sink("{$scratch}/answer.jsonl")
            ->withQueryParameters($query)
            ->withBody($context, 'application/x-tar')
            ->post('build')
            ->throw();

        $body = $response->toPsrResponse()->getBody();

        $body->rewind();

        return $body;
    }

    /**
     * Removes the build cache above the limit, the folders a build keeps for its next time included, the least
     * recently used first. What a build works on stays. Gives the bytes that came back.
     */
    public function pruneBuildCache(int $keepBytes): int
    {
        $filters = json_encode(['until' => ['1h']], JSON_THROW_ON_ERROR);

        // Docker before 28 knows the ceiling as keep-storage, a newer one as max-used-space.
        $response = $this->endpoint()
            ->timeout(self::PRUNE_SECONDS)
            ->withQueryParameters([
                'keep-storage' => $keepBytes,
                'max-used-space' => $keepBytes,
                'all' => 'true',
                'filters' => $filters,
            ])
            ->post('build/prune')
            ->throw();

        return (int) $response->json('SpaceReclaimed', 0);
    }

    /**
     * Every image Docker holds, without the layers a later one is built on, with the room each shares with others.
     *
     * @return list<ImageListing>
     */
    public function listImages(): array
    {
        $listed = $this->endpoint()->get('images/json', ['shared-size' => 1])->throw()->json();

        return array_values(array_map(ImageListing::from(...), $listed));
    }

    /**
     * The text of one file of a container, which Docker answers as an archive of that file; none when there is no such
     * file.
     *
     * @param  string  $containerId
     * @param  string  $path
     * @return Option<string>
     */
    public function readFile(string $containerId, string $path): Option
    {
        $response = $this->containers()->get("{$containerId}/archive", ['path' => $path]);

        if ($response->notFound()) {
            return None::create();
        }

        return TarFile::textOf($response->throw()->body());
    }

    /**
     * What Docker reports of the image; none when Docker holds no image of that name.
     *
     * @param  string  $reference
     * @return Option<ImageInspection>
     */
    public function inspectImage(string $reference): Option
    {
        $image = rawurlencode($reference);
        $response = $this->endpoint()->get("images/{$image}/json");

        if ($response->notFound()) {
            return None::create();
        }

        return new Some(ImageInspection::from($response->throw()->json()));
    }

    /**
     * Every image Docker holds under a tag of the repository.
     *
     * @param  string  $repository
     * @return list<ImageSummary>
     */
    public function imagesOf(string $repository): array
    {
        $filters = json_encode(['reference' => [$repository]], JSON_THROW_ON_ERROR);
        $listed = $this->endpoint()->get('images/json', ['filters' => $filters])->throw()->json();

        return array_values(ImageSummary::collect($listed, 'array'));
    }

    /**
     * Removes one tag, digest name or id, without force, so an image a container still uses stays; one that is gone
     * counts as removed.
     */
    public function removeImageTag(string $tag): void
    {
        $image = rawurlencode($tag);
        $response = $this->endpoint()->delete("images/{$image}");

        if ($response->notFound()) {
            return;
        }

        $response->throw();
    }

    /**
     * Removes the image when it has no name any more, because a newer build took it. One a container or another image
     * still uses stays.
     */
    public function removeNamelessImage(string $id): void
    {
        $isNameless = $this->inspectImage($id)
            ->filter(static fn (ImageInspection $image): bool => $image->repoTags === [])
            ->isDefined();

        if (! $isNameless) {
            return;
        }

        $response = $this->endpoint()->delete('images/'.rawurlencode($id));
        $isKept = $response->notFound() || $response->conflict();

        if (! $isKept) {
            $response->throw();
        }
    }

    /**
     * Whether Docker holds the image.
     */
    public function hasImage(string $name): bool
    {
        $image = rawurlencode($name);
        $response = $this->endpoint()->get("images/{$image}/json");

        if ($response->notFound()) {
            return false;
        }

        return $response->throw()->successful();
    }

    /**
     * Has Docker get the image from where its name points. Its answer is a line for each step, also for an error it met
     * after it began.
     *
     * @param  string  $reference
     * @param  int  $seconds
     * @return void
     *
     * @throws ImageFetchFailed when Docker reports an error, does not end within the seconds or holds no image after it
     */
    public function fetchImage(string $reference, int $seconds): void
    {
        try {
            $response = $this->endpoint()
                ->timeout($seconds)
                ->withQueryParameters(['fromImage' => $reference])
                ->post('images/create');
        } catch (ConnectionException $lost) {
            throw ImageFetchFailed::of($reference, $lost->getMessage(), new Some($lost));
        }

        if ($response->failed()) {
            throw ImageFetchFailed::of($reference, (string) $response->json('message'));
        }

        foreach (self::stepsIn($response->body()) as $step) {
            foreach ($step->error as $error) {
                throw ImageFetchFailed::of($reference, $error);
            }
        }

        if (! $this->hasImage($reference)) {
            throw ImageFetchFailed::unfinished($reference);
        }
    }

    /**
     * Creates the container under its name without starting it, and returns the id Docker gave it. A busy Docker may make it
     * later than this waits, and then it is the one that is used.
     */
    public function createContainer(ContainerStart $start): string
    {
        return $this->createWithin(self::MOST_TRIES, $start);
    }

    /**
     * Has Docker make the container, asked for again while it is not made in time and there are tries left.
     */
    private function createWithin(int $tries, ContainerStart $start): string
    {
        try {
            return $this->requestContainer($start);
        } catch (ConnectionException $lost) {
            return $this->findContainer($start->name)
                ->map(static fn (ContainerInspection $made): string => $made->id)
                ->getOrCall($this->createAgain($tries, $start, $lost, ...));
        } catch (RequestException $refusal) {
            return $this->madeBefore($start, $refusal);
        }
    }

    /**
     * The container an earlier request for the same start made under this name; the refusal when the name belongs to
     * another container, or when Docker refused for another reason.
     */
    private function madeBefore(ContainerStart $start, RequestException $refusal): string
    {
        throw_unless($refusal->response->conflict(), $refusal);

        // The name is taken from the moment Docker begins, and the container can be found once it is made.
        $made = retry(
            self::LOOKS_FOR_CONTAINER,
            $this->foundContainer($start->name, $refusal, ...),
            self::LOOK_MILLISECONDS,
        );

        $label = ContainerDescriptor::LABEL;
        $isOfSameStart = ($made->config->labels[$label] ?? null) === ($start->labels[$label] ?? null);

        throw_unless($isOfSameStart, $refusal);

        return $made->id;
    }

    /**
     * Has Docker make the container and gives its id.
     */
    private function requestContainer(ContainerStart $start): string
    {
        $response = $this->containers()
            ->timeout(self::CREATE_SECONDS)
            ->withQueryParameters(['name' => $start->name])
            ->post('create', ContainerConfigData::fromStart($start))
            ->throw();

        return (string) $response->json('Id');
    }

    /**
     * Starts a container that was made; one that runs already goes on, so a start that did not come in time is asked
     * for again.
     */
    public function startContainer(string $containerId): void
    {
        $this->containers()
            ->retry(self::MOST_TRIES, when: self::isLost(...))
            ->post("{$containerId}/start")
            ->throw();
    }

    /**
     * Whether a request got no answer in time; an answer that refuses it is none of these.
     */
    private static function isLost(mixed $failure): bool
    {
        return $failure instanceof ConnectionException;
    }

    /**
     * The tar archive of the path in the container; none when nothing stands there.
     *
     * @param  string  $containerId
     * @param  string  $path
     * @return Option<StreamInterface>
     */
    public function containerArchive(string $containerId, string $path): Option
    {
        $stream = self::temporaryStream();
        $response = $this->askArchive($containerId, $path, new BoundedSink($stream, self::ARCHIVE_BYTE_LIMIT));

        if ($response->notFound()) {
            return new None();
        }

        $response->throw();

        $stream->rewind();

        return new Some($stream);
    }

    /**
     * The start of the archive of the path, which holds the entry of the path itself; none when nothing stands there.
     * What a folder holds is not waited for.
     *
     * @param  string  $containerId
     * @param  string  $path
     * @return Option<StreamInterface>
     */
    public function containerArchiveEntry(string $containerId, string $path): Option
    {
        $stream = self::temporaryStream();

        try {
            $response = $this->askArchive($containerId, $path, new BoundedSink($stream, self::ENTRY_BYTE_LIMIT));

            if ($response->notFound()) {
                return new None();
            }

            $response->throw();
        } catch (ConnectionException|RequestException $cut) {
            // The sink takes no more than an entry needs, which ends the transfer of a large folder.
            if ($stream->getSize() < self::ENTRY_BYTE_LIMIT) {
                throw $cut;
            }
        }

        $stream->rewind();

        return new Some($stream);
    }

    /**
     * Docker's answer to a request for the archive of the path, its bytes written into the sink. It takes as long as
     * bytes keep coming, as the programs of an agent image are hundreds of megabytes.
     */
    private function askArchive(string $containerId, string $path, BoundedSink $sink): Response
    {
        $silence = [
            CURLOPT_LOW_SPEED_LIMIT => 1,
            CURLOPT_LOW_SPEED_TIME => self::SILENT_SECONDS,
        ];

        return $this->containers()
            ->timeout(0)
            ->withOptions([
                'sink' => $sink,
                'curl' => $silence,
            ])
            ->withQueryParameters(['path' => $path])
            ->get("{$containerId}/archive");
    }

    /**
     * A stream of its own that goes to disk once it grows.
     */
    private static function temporaryStream(): StreamInterface
    {
        return Utils::streamFor(Utils::tryFopen('php://temp', 'w+b'));
    }

    /**
     * What Docker reports of the container.
     */
    public function inspectContainer(string $containerId): ContainerInspection
    {
        $response = $this->containers()->get("{$containerId}/json")->throw();

        return ContainerInspection::from($response->json());
    }

    /**
     * The container under the name, running or not, if Docker holds one.
     *
     * @param  string  $name
     * @return Option<ContainerInspection>
     */
    public function findContainer(string $name): Option
    {
        $response = $this->containers()->get("{$name}/json");

        if ($response->notFound()) {
            return new None();
        }

        return new Some(ContainerInspection::from($response->throw()->json()));
    }

    /**
     * Stops the container; one that is gone already is as stopped as it gets.
     */
    public function stopContainer(string $containerId, int $graceSeconds): void
    {
        $response = $this->containers()->withQueryParameters(['t' => $graceSeconds])->post("{$containerId}/stop");

        if ($response->notFound()) {
            return;
        }

        $response->throw();
    }

    /**
     * Kills the container; one that is gone (404) or no longer running (409) has nothing left to kill.
     */
    public function killContainer(string $containerId): void
    {
        $response = $this->containers()->post("{$containerId}/kill");

        if (self::hasNothingToKill($response)) {
            return;
        }

        $response->throw();
    }

    /**
     * What the container printed so far, its output and its errors in the order they came.
     */
    public function containerLogs(string $containerId): string
    {
        return $this->printedBy($containerId, [
            'stdout' => 1,
            'stderr' => 1,
        ]);
    }

    /**
     * What the container printed so far as its output, without its errors.
     */
    public function containerStandardOutput(string $containerId): string
    {
        return $this->printedBy($containerId, ['stdout' => 1]);
    }

    /**
     * What the container printed so far as its errors, without its output.
     */
    public function containerErrors(string $containerId): string
    {
        return $this->printedBy($containerId, ['stderr' => 1]);
    }

    /**
     * What the container printed so far in the streams asked for.
     *
     * @param  string  $containerId
     * @param  array<string, int>  $query
     * @return string
     */
    private function printedBy(string $containerId, array $query): string
    {
        $body = $this->containers()->get("{$containerId}/logs", $query)->throw()->body();

        return DockerLogText::of($body);
    }

    /**
     * Every container the daemon holds, running or not.
     *
     * @return list<ContainerSummary>
     */
    public function listContainers(): array
    {
        $listed = $this->containers()->get('json', ['all' => 1])->throw()->json();

        $containers = array_map(ContainerSummary::from(...), $listed);

        return array_values($containers);
    }

    /**
     * Makes the volume with the labels, or keeps the one of that name Docker holds already, whatever its labels. Docker's
     * answer leaves out the labels of a volume that was there, so the volume is read with findVolume.
     *
     * @param  string  $name
     * @param  array<string, string>  $labels
     * @return void
     */
    public function createVolume(string $name, array $labels): void
    {
        $this->endpoint()->post('volumes/create', [
            'Name' => $name,
            'Labels' => $labels,
        ])->throw();
    }

    /**
     * The volume of that name; none when Docker holds none.
     *
     * @param  string  $name
     * @return Option<VolumeInspection>
     */
    public function findVolume(string $name): Option
    {
        $response = $this->endpoint()->get("volumes/{$name}");

        if ($response->notFound()) {
            return None::create();
        }

        return new Some(VolumeInspection::from($response->throw()->json()));
    }

    /**
     * Whether any container, running or stopped, has the volume mounted.
     */
    public function hasContainerWithVolume(string $name): bool
    {
        $filters = json_encode(['volume' => [$name]], JSON_THROW_ON_ERROR);

        $listed = $this->containers()->get('json', [
            'all' => 1,
            'filters' => $filters,
        ])->throw()->json();

        return $listed !== [];
    }

    /**
     * Deletes the volume of that name; one Docker no longer holds counts as deleted.
     */
    public function deleteVolume(string $name): void
    {
        $response = $this->endpoint()->delete("volumes/{$name}");

        if (! $response->notFound()) {
            $response->throw();
        }
    }

    /**
     * Every volume that carries the installation's label.
     *
     * @param  string  $installationId
     * @return list<VolumeInspection>
     */
    public function listVolumes(string $installationId): array
    {
        return $this->volumesWhere('label', VolumeLabel::Installation->value."={$installationId}");
    }

    /**
     * Every volume that carries the label of an installation, whichever that is.
     *
     * @return list<VolumeInspection>
     */
    public function listLabelledVolumes(): array
    {
        return $this->volumesWhere('label', VolumeLabel::Installation->value);
    }

    /**
     * Every volume with the text somewhere in its name.
     *
     * @param  string  $text
     * @return list<VolumeInspection>
     */
    public function listVolumesWithName(string $text): array
    {
        return $this->volumesWhere('name', $text);
    }

    /**
     * How many bytes each volume holds, by its name, without those Docker could not measure.
     *
     * @return array<string, int>
     */
    public function volumeSizes(): array
    {
        return $this->endpoint()
            ->timeout(self::MEASURE_SECONDS)
            ->get('system/df', ['type' => 'volume'])
            ->throw()
            ->collect('Volumes')
            ->whereNotNull('UsageData.Size')
            ->where('UsageData.Size', '>=', 0)
            ->pluck('UsageData.Size', 'Name')
            ->all();
    }

    /**
     * What Docker keeps of images, build cache and volumes, which it measures for the answer.
     */
    public function usage(): DockerUsage
    {
        $report = $this->endpoint()->timeout(self::MEASURE_SECONDS)->get('system/df')->throw();

        $images = array_values(ImageListing::collect($report->collect('Images')->all(), 'array'));

        $buildCache = $report->collect('BuildCache')->where('Shared', false);
        $buildCacheBytes = (int) $buildCache->sum('Size');
        $cutoff = CarbonImmutable::now()->subHour();

        $clearableBuildCacheBytes = (int) $buildCache
            ->whereStrict('InUse', false)
            ->filter(static function (array $entry) use ($cutoff): bool {
                $createdAt = Option::fromArraysValue($entry, 'CreatedAt');
                $usedAt = Option::fromArraysValue($entry, 'LastUsedAt')->orElse($createdAt);

                return $usedAt->map(CarbonImmutable::parse(...))
                    ->filter(static fn (CarbonImmutable $date): bool => $date->lessThanOrEqualTo($cutoff))
                    ->isDefined();
            })
            ->sum('Size');

        $volumes = $report->collect('Volumes')
            ->whereNotNull('UsageData.Size')
            ->where('UsageData.Size', '>=', 0);

        $layersBytes = (int) $report->json('LayersSize', 0);
        $volumeBytes = $volumes->pluck('UsageData.Size', 'Name')->all();
        $unusedVolumes = $volumes->whereStrict('UsageData.RefCount', 0)->pluck('Name')->values()->all();

        return new DockerUsage(
            $layersBytes,
            $images,
            $buildCacheBytes,
            $volumeBytes,
            $clearableBuildCacheBytes,
            $unusedVolumes,
        );
    }

    /**
     * Every volume Docker finds by one of its filters.
     *
     * @param  string  $filter
     * @param  string  $value
     * @return list<VolumeInspection>
     */
    private function volumesWhere(string $filter, string $value): array
    {
        $filters = json_encode([$filter => [$value]], JSON_THROW_ON_ERROR);
        $listed = $this->endpoint()->get('volumes', ['filters' => $filters])->throw()->collect('Volumes');

        return array_values(array_map(VolumeInspection::from(...), $listed->all()));
    }

    /**
     * The container's last lines of output and errors, at most the number given.
     */
    public function recentLogs(string $containerId, int $lineLimit): string
    {
        $query = [
            'stdout' => 1,
            'stderr' => 1,
            'tail' => $lineLimit,
        ];

        $body = $this->containers()->get("{$containerId}/logs", $query)->throw()->body();

        return DockerLogText::of($body);
    }

    /**
     * Waits until the container's command ends, at most the seconds given, and returns its exit code.
     *
     * @param  string  $containerId
     * @param  int  $seconds
     * @return int
     *
     * @throws IncompleteDockerReply when Docker's answer holds no exit code or an error
     */
    public function waitForContainer(string $containerId, int $seconds): int
    {
        $response = $this->containers()->timeout($seconds)->post("{$containerId}/wait")->throw();
        $exitCode = $response->json('StatusCode');
        $isComplete = is_int($exitCode) && $response->json('Error') === null;

        if ($isComplete) {
            return $exitCode;
        }

        throw IncompleteDockerReply::waiting($containerId);
    }

    /**
     * Removes the container; one that is gone already counts as removed.
     */
    public function removeContainer(string $containerId): void
    {
        $response = $this->containers()->withQueryParameters([
            'force' => 'true',
            'v' => 'true',
        ])->delete($containerId);

        if ($response->notFound()) {
            return;
        }

        $response->throw();
    }

    /**
     * How many programs run in the container without those whose command holds the word; none in one that is stopped or
     * gone.
     */
    public function programCountOf(string $containerId, string $leftOut): int
    {
        $response = $this->containers()->get("{$containerId}/top");

        if ($response->notFound() || $response->conflict()) {
            return 0;
        }

        // A rootless Docker without cgroups can't list them.
        if ($response->serverError()) {
            return $this->programCountFromProc($containerId, $leftOut);
        }

        // The command stands last in each row.
        $commands = array_map(array_last(...), $response->throw()->json('Processes', []));

        return new Collection($commands)->reject(str_contains(?, $leftOut))->count();
    }

    /**
     * The same count, made by a shell in the container from what /proc holds there; its exit code is the count.
     */
    private function programCountFromProc(string $containerId, string $leftOut): int
    {
        $command = ['sh', '-c', self::PROGRAM_COUNTING, 'sh', $leftOut];
        $execId = $this->createExec($containerId, ExecStart::inContainerFolder($command, new EnvironmentVariableBag()));

        // The answer ends when the shell does.
        $this->exec()
            ->timeout(self::COUNT_SECOND_LIMIT)
            ->post("{$execId}/start", ExecStartConfigData::attached())
            ->throw();

        return $this->inspectExec($execId)->exitCode->getOrThrow(ExecStreamFailed::refused($execId, 'still running'));
    }

    /**
     * The container's current memory and CPU use.
     */
    public function containerUsage(string $containerId): ContainerUsageData
    {
        $response = $this->containers()->get("{$containerId}/stats", ['stream' => 'false'])->throw();

        return ContainerUsageData::fromReport($response->fluent());
    }

    /**
     * The CPUs and memory of the machine Docker runs on.
     */
    public function machineCapacity(): MachineCapacityData
    {
        return MachineCapacityData::from($this->systemDetails());
    }

    /**
     * The machine Docker builds and runs images on.
     */
    public function imageMachine(): ImageMachine
    {
        return ImageMachine::from($this->systemDetails());
    }

    /**
     * What Docker reports of itself and the machine it runs on.
     *
     * @return array<string, mixed>
     */
    private function systemDetails(): array
    {
        return $this->endpoint()->get('info')->throw()->json();
    }

    /**
     * Prepares a command to run inside the running container, and returns the run's id.
     */
    public function createExec(string $containerId, ExecStart $start): string
    {
        $config = ExecConfigData::fromStart($start);

        $response = $this->containers()->post("{$containerId}/exec", $config)->throw();

        return (string) $response->json('Id');
    }

    /**
     * Starts the exec with its output attached and returns the stream. The request goes through the HTTP client on a
     * curl multi handler, and each read waits at most a second.
     */
    public function attachExec(string $execId): ExecOutput
    {
        $transfer = new CurlMultiHandler(['select_timeout' => self::READ_WAIT_SECOND_LIMIT]);
        $received = new BufferStream(PHP_INT_MAX);

        $exchange = $this->exec()
            ->setHandler($transfer)
            ->async()
            ->timeout(0)
            ->withOptions(['sink' => $received])
            ->post("{$execId}/start", ExecStartConfigData::attached())
            ->buildPromise();

        return new ExecOutput($transfer, $received, $exchange, $execId);
    }

    /**
     * Starts the prepared run without reading its output.
     */
    public function startDetachedExec(string $execId): void
    {
        $this->exec()->post("{$execId}/start", ExecStartConfigData::detached())->throw();
    }

    /**
     * What Docker reports of the run.
     */
    public function inspectExec(string $execId): ExecState
    {
        $response = $this->exec()->get("{$execId}/json")->throw();

        return ExecState::from($response->json());
    }

    /**
     * The files of the image as the tar archive Docker takes for a build's context, written into the scratch folder and
     * read as it is sent, so a context of some hundred megabytes never lies in memory. Each is readable by everybody.
     */
    private function contextIn(DockerImage $image, string $scratch): StreamInterface
    {
        $this->files->ensureDirectoryExists($scratch);

        $archive = "{$scratch}/context.tar";

        $packed = new PharData($archive);

        // Without buffering each changed right writes the whole archive again.
        $packed->startBuffering();

        $packed->buildFromDirectory($image->contextFolder());

        $this->openToReaders($packed, $image->contextFolder());

        $dockerfile = $this->files->get($image->dockerfile());

        foreach (SharedBuildFiles::namedIn($dockerfile) as $name => $path) {
            $packed->addFromString($name, $this->files->get($path));

            $packed[$name]->chmod(self::SHARED_FILE_MODE);
        }

        $packed->stopBuffering();

        return new LazyOpenStream($archive, 'r');
    }

    /**
     * Gives each file of the archive the rights it is packed with.
     */
    private function openToReaders(PharData $packed, string $folder): void
    {
        foreach ($this->files->allFiles($folder, hidden: true) as $stream) {
            $held = $stream->getPerms() & 0o777;
            $mode = PackedFileMode::of($held);

            if ($mode === $held) {
                continue;
            }

            $name = $stream->getRelativePathname();

            // The rights of a file taken from the disk cannot be changed, so its content is added in its place.
            $packed->addFromString($name, $this->files->get($stream->getPathname()));

            $packed[$name]->chmod($mode);
        }
    }

    /**
     * A request about containers, its address relative to /containers.
     */
    private function containers(): PendingRequest
    {
        return $this->endpointUnder('containers');
    }

    /**
     * A request about execs, its address relative to /exec.
     */
    private function exec(): PendingRequest
    {
        return $this->endpointUnder('exec');
    }

    /**
     * A request to the Docker Engine API on the agent daemon's socket, its address relative to the API's root.
     */
    private function endpoint(): PendingRequest
    {
        return $this->http
            ->baseUrl('http://'.self::HOST)
            ->withOptions(['curl' => [CURLOPT_UNIX_SOCKET_PATH => $this->socket]]);
    }

    /**
     * A request to the Docker Engine API on the agent daemon's socket, its address relative to the path.
     */
    private function endpointUnder(string $path): PendingRequest
    {
        return $this->endpoint()->baseUrl('http://'.self::HOST."/{$path}");
    }

    /**
     * The steps Docker printed, a line for each.
     *
     * @param  string  $printed
     * @return Generator<int, BuildStep>
     */
    private static function stepsIn(string $printed): Generator
    {
        $lines = explode("\n", trim($printed));

        foreach (array_filter($lines) as $line) {
            yield from BuildStep::stepsOf($line);
        }
    }

    /**
     * Whether the answer says the container is gone or not running, so nothing is left to kill.
     */
    private static function hasNothingToKill(Response $response): bool
    {
        return $response->notFound() || $response->conflict();
    }

    /**
     * Creates the container again while tries are left, and throws what went wrong otherwise.
     */
    private function createAgain(int $tries, ContainerStart $start, ConnectionException $lost): string
    {
        if ($tries <= 1) {
            throw $lost;
        }

        return $this->createWithin($tries - 1, $start);
    }

    /**
     * The container of the name; the refusal is thrown while there is none.
     */
    private function foundContainer(string $name, RequestException $refusal): ContainerInspection
    {
        return $this->findContainer($name)->getOrThrow($refusal);
    }
}
