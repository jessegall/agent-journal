<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerLimit;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Docker\Exceptions\ImageBuildFailed;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Cache\Repository;

/**
 * Reads a file as a check read it, from the snapshot its run kept in the private volume, which only a container reaches.
 * A file that was read stays in the cache for a while, so going through its findings starts no container again.
 */
#[Scoped]
final readonly class SnapshotFileReader
{
    private const string IMAGE = 'journal-plugin-file';

    private const string DOCKERFILE = 'domain/Plugins/resources/file/Dockerfile';

    private const int SECONDS_LIMIT = 20;

    /**
     * How many seconds a file that was read stays in the cache.
     */
    private const int KEPT_SECONDS = 3600;

    /**
     * The megabytes Docker keeps of what the container printed: the largest file of a snapshot, packed as text.
     */
    private const int LOG_MEGABYTE_LIMIT = 4;

    public function __construct(private ShortLivedContainerRunner $containers, private Repository $cache) {}

    /**
     * The text of the file at the path; none when the snapshot or the file is gone, or when it is no text.
     *
     * @param  PluginCheckRun  $run
     * @param  string  $path
     * @return Option<string>
     */
    public function textOf(PluginCheckRun $run, string $path): Option
    {
        $key = "plugins.snapshot-file.{$run->id}.".hash('sha256', $path);
        $kept = $this->cache->get($key);

        if (is_string($kept)) {
            return new Some($kept);
        }

        $text = Option::fromValue($run->snapshot_folder)->flatMap($this->read(?, $path));

        foreach ($text as $read) {
            $this->cache->put($key, $read, self::KEPT_SECONDS);
        }

        return $text;
    }

    /**
     * The texts of the files at the paths, by path; one that is gone, too large or no text is left out.
     *
     * @param  PluginCheckRun  $run
     * @param  non-empty-list<string>  $paths
     * @param  int  $bytesLimit  the most bytes of one file
     * @return array<string, string>
     */
    public function textsOf(PluginCheckRun $run, array $paths, int $bytesLimit): array
    {
        $environment = new EnvironmentVariableBag()
            ->with('FILES', implode("\n", $paths))
            ->with('MAX_BYTES', (string) $bytesLimit);

        $printed = Option::fromValue($run->snapshot_folder)
            ->flatMap($this->printed(?, $environment))
            ->map(explode("\n", ?))
            ->getOrElse([]);

        $texts = [];

        foreach ($paths as $position => $path) {
            foreach (Option::fromValue($printed[$position] ?? '')->flatMap(self::unpacked(...)) as $text) {
                $texts[$path] = $text;
            }
        }

        return $texts;
    }

    /**
     * The text of the file in the folder of the volume, as a container printed it.
     *
     * @param  string  $folder
     * @param  string  $path
     * @return Option<string>
     */
    private function read(string $folder, string $path): Option
    {
        return $this->printed($folder, new EnvironmentVariableBag()->with('FILE', $path))->flatMap(self::unpacked(...));
    }

    /**
     * What a container printed that sees the folder of the volume read only; none when it failed.
     *
     * @param  string  $folder
     * @param  EnvironmentVariableBag  $values
     * @return Option<string>
     */
    private function printed(string $folder, EnvironmentVariableBag $values): Option
    {
        $environment = $values->with('FOLDER', "/snapshots/{$folder}");
        $snapshots = MountSource::of(CheckoutSnapshotter::VOLUME)->readOnlyAt('/snapshots');

        $start = ContainerStart::shortLived(self::IMAGE, $environment, [$snapshots])
            ->isolatedWithin(ContainerLimit::of(cores: 1, memory: 1))
            ->withLogOf(self::LOG_MEGABYTE_LIMIT);

        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);

        try {
            $result = $this->containers->run($container);
        } catch (ImageBuildFailed) {
            return new None();
        }

        if (! $result->hasExitedWith(0)) {
            return new None();
        }

        return new Some($result->output);
    }

    /**
     * The text a container packed; none when a page cannot show it as text.
     *
     * @param  string  $packed
     * @return Option<string>
     */
    private static function unpacked(string $packed): Option
    {
        $bytes = (string) base64_decode($packed, true);
        $isText = mb_check_encoding($bytes, 'UTF-8') && ! str_contains($bytes, "\0");

        return Option::when($isText, $bytes);
    }
}
