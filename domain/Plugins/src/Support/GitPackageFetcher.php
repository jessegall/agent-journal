<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\ShortLivedContainer;
use Domain\Plugins\Data\StagePluginReleaseData;
use Domain\Plugins\Dto\PluginManifest;
use Domain\Plugins\Exceptions\PluginRefused;
use Illuminate\Filesystem\Filesystem;

/**
 * Fetches the files of one exact commit of a plugin's https repository into a staging folder, through a container of
 * its own that holds no login, mounts nothing and runs nothing the repository holds. A tag that no
 * longer points at the commit asked for is refused.
 */
final readonly class GitPackageFetcher
{
    private const string IMAGE = 'journal-plugin-git-stage';

    private const string DOCKERFILE = 'domain/Plugins/resources/git-stage/Dockerfile';

    private const int SECONDS_LIMIT = 120;

    public function __construct(private ShortLivedContainerRunner $containers, private Filesystem $disk) {}

    /**
     * Writes the manifest and the files it names of the source's commit, or of the one its tag or branch points at,
     * into the staging folder, and gives that commit.
     */
    public function fetchInto(StagePluginReleaseData $source, string $staging): string
    {
        if ($source->commit->isEmpty() && $source->revision->isEmpty()) {
            throw PluginRefused::commitMissing();
        }

        self::assertRepository($source->location);

        $environment = new EnvironmentVariableBag()
            ->with('REPOSITORY', $source->location)
            ->with('REVISION', $source->revision->getOrElse(''))
            ->with('COMMIT', $source->commit->getOrElse(''))
            ->with('MAX_FILES', (string) (PluginManifest::FILES_LIMIT + 1))
            ->with('MAX_FILE_BYTES', (string) PluginPackage::FILE_BYTES_LIMIT)
            ->with('MAX_TOTAL_BYTES', (string) PluginPackage::TOTAL_BYTES_LIMIT);

        $result = $this->resultWith($environment);
        $printed = $result->hasExitedWith(0) ? $result->output : "result\tunreachable\n";

        return $this->writePrinted($printed, $staging);
    }

    /**
     * The repository's tags with their pinned commits, preferring the peeled commit of an annotated tag.
     *
     * @param  string  $repository
     * @return array<string, string>
     */
    public function tagsOf(string $repository): array
    {
        self::assertRepository($repository);

        $environment = new EnvironmentVariableBag()->with('REPOSITORY', $repository)->with('LIST_TAGS', 'yes');
        $result = $this->resultWith($environment);

        if (! $result->hasExitedWith(0) || ! str_ends_with($result->output, "result\ttags\n")) {
            throw PluginRefused::unreachable();
        }

        $tags = [];
        $peeled = [];

        foreach (explode("\n", $result->output) as $line) {
            if (preg_match('~^([0-9a-f]{40})\t(refs/tags/[^\s^]{1,110})(\^\{\})?$~D', $line, $match) !== 1) {
                continue;
            }

            if (isset($match[3])) {
                $peeled[$match[2]] = $match[1];
            } else {
                $tags[$match[2]] = $match[1];
            }
        }

        return array_replace($tags, array_intersect_key($peeled, $tags));
    }

    /**
     * How the container that reads a repository over the network ended with the values.
     */
    private function resultWith(EnvironmentVariableBag $environment): ContainerResult
    {
        $start = ContainerStart::shortLived(self::IMAGE, $environment, []);
        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);

        return $this->containers->run($container);
    }

    /**
     * Writes each file the container printed, once it printed that the package was staged, and gives the commit it
     * fetched; refused for any other end.
     */
    private function writePrinted(string $printed, string $staging): string
    {
        $commit = '';
        $files = [];
        $result = ['unreachable'];

        foreach (explode("\n", $printed) as $line) {
            $fields = explode("\t", $line);

            match ($fields[0]) {
                'commit' => $commit = $fields[1] ?? '',
                'file' => $files[$fields[1] ?? ''] = $fields[2] ?? '',
                'result' => $result = array_slice($fields, 1),
                default => null,
            };
        }

        match ($result[0] ?? '') {
            'staged' => $this->write($files, $staging),
            'moved' => throw PluginRefused::revisionMoved(),
            'refused' => throw self::refusalOf($result[1] ?? '', $result[2] ?? ''),
            default => throw PluginRefused::unreachable(),
        };

        return $commit;
    }

    /**
     * The refusal for the reason the container printed about the path.
     */
    private static function refusalOf(string $reason, string $path): PluginRefused
    {
        return match ($reason) {
            'not-https' => PluginRefused::notHttps(),
            'invalid-manifest' => PluginRefused::invalidManifest(),
            'unsafe-path' => PluginRefused::unsafePath($path),
            'missing-file' => PluginRefused::missingFile($path),
            'not-a-file' => PluginRefused::notPlainFile($path),
            'too-large' => PluginRefused::tooLarge(),
            default => PluginRefused::unreachable(),
        };
    }

    /**
     * Writes the files, each by its safe path, from their base64 bytes.
     *
     * @param  array<string, string>  $files
     * @param  string  $staging
     */
    private function write(array $files, string $staging): void
    {
        foreach ($files as $path => $encoded) {
            $bytes = base64_decode($encoded, true);

            if (! PackagePath::isSafe($path) || $bytes === false) {
                throw PluginRefused::unsafePath($path);
            }

            $this->disk->ensureDirectoryExists(dirname("{$staging}/{$path}"));

            $this->disk->put("{$staging}/{$path}", $bytes);
        }
    }

    /**
     * Refuses a repository that is not reached over https, or whose address carries a login.
     */
    private static function assertRepository(string $repository): void
    {
        $parts = parse_url($repository);
        $parts = is_array($parts) ? $parts : [];

        $isPlainHttps = isset($parts['scheme'], $parts['host']) && $parts['scheme'] === 'https'
            && ! isset($parts['user']) && ! isset($parts['pass']) && ! isset($parts['query'])
            && ! isset($parts['fragment']);

        if (! $isPlainHttps) {
            throw PluginRefused::notHttps();
        }
    }
}
