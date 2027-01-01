<?php

declare(strict_types=1);

namespace App\Engine\Docker;

use App\Engine\Docker\Contracts\DockerService;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\ImageInspection;
use App\Engine\Docker\Dto\ImageSeal;
use App\Engine\Docker\Dto\SealPaths;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Support\Str;

/**
 * Reads the digest of the files and settings of an image that nothing on top of it may change. The files are read from a
 * container that never starts, so no program of the image takes part.
 */
#[Scoped]
final readonly class ImageSealReader
{
    /**
     * The user and group a sealed image starts as, by number, so no file of the image says who that is.
     */
    public const string AGENT_USER = '10001:10001';

    /**
     * The start of the names of the labels the journal reads from an image.
     */
    private const string OWN_LABELS = 'journal.';

    /**
     * The starts of the names of the variables an image may not set differently.
     */
    private const array GUARDED_VARIABLES = [
        'JOURNAL_',
        'LD_',
        'BASH_ENV=',
        'ENV=',
        'NODE_OPTIONS=',
        'CURL_',
        'CLAUDE_',
        'CODEX_',
        'ANTHROPIC_',
        'OPENAI_',
        'http_proxy=',
        'https_proxy=',
        'all_proxy=',
        'no_proxy=',
        'HTTP_PROXY=',
        'HTTPS_PROXY=',
        'ALL_PROXY=',
        'NO_PROXY=',
    ];

    /**
     * How long, in seconds, the digest of an image is remembered. An image id always names the same bytes.
     */
    private const int REMEMBERED_SECONDS = 30 * 86_400;

    /**
     * Which way of reading a digest is made with, counted up when what is read changes. An image sealed another way is
     * sealed again.
     */
    public const string READING = '2';

    public function __construct(
        private DockerService $docker,
        private Repository $cache,
    ) {}

    /**
     * The seal of the image's protected files and settings, read once for each image id.
     *
     * @param  string  $image  the id of the image, never a tag
     * @param  SealPaths  $paths
     * @return ImageSeal
     */
    public function sealOf(string $image, SealPaths $paths): ImageSeal
    {
        $named = [self::READING, $image, ...$paths->restored, ...$paths->watched, ...$paths->folders];
        $key = 'docker.image-seal.'.hash('sha256', implode(' ', $named));

        $digest = $this->cache->remember($key, self::REMEMBERED_SECONDS, fn (): string => $this->read($image, $paths));

        return new ImageSeal($paths->readAs(self::READING), $digest);
    }

    /**
     * The paths the image can be held to: one to be copied back that it does not have has to stay absent.
     *
     * @param  string  $image  the id of the image, never a tag
     * @param  SealPaths  $paths
     * @return SealPaths
     */
    public function pathsIn(string $image, SealPaths $paths): SealPaths
    {
        $key = 'docker.image-paths.'.hash('sha256', implode(' ', [$image, ...$paths->restored]));

        $held = $this->cache->remember($key, self::REMEMBERED_SECONDS, fn (): array => $this->docker
            ->withCreatedContainer($this->unstartedContainerOf($image), $this->heldIn(?, $paths->restored)));

        return $paths->restoringOnly($held);
    }

    /**
     * Whether the image starts as the agent's user, by number.
     */
    public function runsAsAgent(string $image): bool
    {
        return $this->docker->inspectImage($image)
            ->flatMap(static fn (ImageInspection $found): Option => $found->user())
            ->filter(static fn (string $user): bool => $user === self::AGENT_USER)
            ->isDefined();
    }

    /**
     * Whether the image still looks for programs in the folders of the other one first; folders may only come after.
     */
    public function keepsPath(string $provider, string $image): bool
    {
        $first = $this->pathsOf($provider);
        $found = $this->pathsOf($image);

        if ($found === $first) {
            return true;
        }

        foreach ($first as $path) {
            foreach ($found as $longer) {
                return str_starts_with($longer, "{$path}:");
            }
        }

        return false;
    }

    /**
     * The PATH the image names; none when it names none.
     *
     * @param  string  $image
     * @return list<string>
     */
    private function pathsOf(string $image): array
    {
        return $this->docker->inspectImage($image)
            ->map(static fn (ImageInspection $found): array => $found->variablesStarting(['PATH=']))
            ->getOrElse([]);
    }

    /**
     * The digest of the paths and of the image's entrypoint, guarded variables, health check, build triggers and
     * labels of the journal.
     *
     * @param  string  $image
     * @param  SealPaths  $paths
     * @return string
     */
    private function read(string $image, SealPaths $paths): string
    {
        return $this->docker->withCreatedContainer(
            $this->unstartedContainerOf($image),
            $this->digestIn(?, $image, $paths),
        );
    }

    /**
     * A container to read the image's files from.
     */
    private function unstartedContainerOf(string $image): ContainerStart
    {
        return new ContainerStart(
            image: $image,
            name: 'journal-seal-'.Str::lower((string) Str::ulid()),
            command: ['true'],
            labels: [ContainerStart::PROBE_LABEL => '1'],
            isOffline: true,
        );
    }

    /**
     * Of the paths, those the container has.
     *
     * @param  string  $containerId
     * @param  list<string>  $paths
     * @return list<string>
     */
    private function heldIn(string $containerId, array $paths): array
    {
        return array_values(array_filter(
            $paths,
            fn (string $path): bool => $this->docker->entryOf($containerId, rtrim($path, '/'))->isDefined(),
        ));
    }

    /**
     * The digest of the paths in the container and of the image's entrypoint and guarded variables.
     *
     * @param  string  $containerId
     * @param  string  $image
     * @param  SealPaths  $paths
     * @return string
     */
    private function digestIn(string $containerId, string $image, SealPaths $paths): string
    {
        $parts = [];

        foreach ([...$paths->restored, ...$paths->watched] as $path) {
            $listing = $this->docker->archiveOf($containerId, rtrim($path, '/'))
                ->map(TarListing::of(...))
                ->getOrElse([]);

            $parts[] = "{$path}\n".implode("\n", $listing);
        }

        foreach ($paths->folders as $folder) {
            $parts[] = $folder;

            foreach ($this->docker->entryOf($containerId, $folder) as $entry) {
                $parts[] = TarListing::firstOf($entry);
            }
        }

        foreach ($this->docker->inspectImage($image) as $found) {
            $parts[] = implode(' ', $found->entrypoint()->getOrElse([]));
            $parts[] = implode("\n", $found->variablesStarting(self::GUARDED_VARIABLES));
            $parts[] = $found->standingOrders(self::OWN_LABELS);
        }

        return hash('sha256', implode("\n\n", $parts));
    }
}
