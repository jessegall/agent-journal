<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Domain\Projects\Contracts\ProjectBundleContract;
use Domain\Projects\Data\BundleManifestData;
use Domain\Projects\Dto\GitFolder;
use Domain\Projects\Dto\PackedBundle;
use Domain\Projects\Dto\PackedPrivateFiles;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

/**
 * Packs and accepts one branch using the file transfer container, without a network or Git credentials.
 */
final readonly class BundleGitRunner
{
    private const string STAGED = '/staged';

    private const string BUNDLE = self::STAGED.'/history.bundle';

    private const string STORE = '/store';

    private const int SECONDS_LIMIT = 900;

    private const int WRITABLE_STAGE = 0777;

    private const int READABLE_FILE = 0644;

    private const int PRIVATE_FILE = 0600;

    public function __construct(
        private TransferContainer $container,
        private BundleFiles $bundles,
        private Filesystem $files,
        private AccountProviderRegistry $providers,
        private PrivateBundleFiles $privateFiles,
    ) {}

    /**
     * The bundle of the requested commit from a stored project, or none when packing is refused.
     *
     * @param  ProjectBundleContract  $bundle
     * @param  GitFolder  $source
     * @param  Option<string>  $commit
     * @return Option<PackedBundle>
     */
    public function pack(ProjectBundleContract $bundle, GitFolder $source, Option $commit = new None()): Option
    {
        $staged = $this->bundles->openFolder($bundle->projectId, $bundle->id);
        $work = $this->workFolder($staged);

        $environment = $this->environment($bundle)
            ->with('MODE', 'pack-branch')
            ->with('SOURCE', $source->source);

        foreach ($commit->orElse($bundle->requestedCommit) as $revision) {
            $environment = $environment->with('COMMIT', $revision);
        }

        try {
            $mounts = [...$source->mounts, Mount::writable($work, self::STAGED), $this->storeMount($bundle)];
            $packed = $this->container->run($environment, $mounts, self::SECONDS_LIMIT);

            return $this->keepPacked($packed, $work, $staged);
        } finally {
            $this->files->deleteDirectory($work);
        }
    }

    /**
     * The selected ignored files, packed offline from a read-only mount of the source.
     *
     * @param  ProjectBundleContract  $bundle
     * @param  GitFolder  $source
     * @return Option<PackedPrivateFiles>
     */
    public function packPrivate(ProjectBundleContract $bundle, GitFolder $source): Option
    {
        $staged = $this->bundles->openFolder($bundle->projectId, $bundle->id);
        $work = $this->workFolder($staged);
        $paths = implode("\n", $bundle->privatePaths);

        $environment = $this->environment($bundle)
            ->with('MODE', 'pack-private')
            ->with('SOURCE', $source->source)
            ->with('PRIVATE_PATHS', $paths);

        try {
            $mounts = [...$source->mounts, Mount::writable($work, self::STAGED)];
            $result = $this->container->run($environment, $mounts, self::SECONDS_LIMIT);

            if (! $result->hasExitedWith(0)) {
                return new None();
            }

            $file = $this->bundles->pathOf($work);

            return $this->privateFiles->keep($bundle, $file);
        } finally {
            $this->files->deleteDirectory($work);
        }
    }

    /**
     * A bundle of a commit the project store already has.
     *
     * @param  ProjectBundleContract  $bundle
     * @param  string  $commit
     * @return Option<PackedBundle>
     */
    public function repack(ProjectBundleContract $bundle, string $commit): Option
    {
        $store = $this->bundles->openStore($bundle->projectId);
        $source = GitFolder::plain(MountSource::of($store));

        return $this->pack($bundle, $source, new Some($commit));
    }

    /**
     * The returned branch is available in the destination when it was verified and Git accepted it there.
     */
    public function accept(ProjectBundleContract $bundle, GitFolder $target): bool
    {
        $staged = $this->bundles->openFolder($bundle->projectId, $bundle->id);

        $environment = $this->environment($bundle)
            ->with('MODE', 'accept-branch')
            ->with('TARGET', $target->source);

        $destination = $target->writable();
        $file = $this->bundles->pathOf($staged);

        $this->files->chmod($file, self::READABLE_FILE);

        try {
            $mounts = [...$destination->mounts, Mount::readOnly($file, self::BUNDLE)];

            return $this->container->run($environment, $mounts, self::SECONDS_LIMIT)->hasExitedWith(0);
        } finally {
            $this->files->chmod($file, self::PRIVATE_FILE);
        }
    }

    /**
     * The uploaded bundle when the complete file and its one branch are valid.
     *
     * @param  ProjectBundleContract  $bundle
     * @return Option<PackedBundle>
     */
    public function inspect(ProjectBundleContract $bundle): Option
    {
        $staged = $this->bundles->openFolder($bundle->projectId, $bundle->id);
        $environment = $this->environment($bundle)->with('MODE', 'check-branch')->with('OUTPUT', '/out/history.bundle');

        foreach ($bundle->manifest as $manifest) {
            foreach ($this->bundles->assemble($staged, $manifest) as $file) {
                $work = $this->workFolder($staged);

                $this->files->chmod($file, self::READABLE_FILE);

                try {
                    $mounts = [
                        Mount::readOnly($file, self::BUNDLE),
                        Mount::writable($work, '/out'),
                        $this->storeMount($bundle),
                    ];

                    $result = $this->container->run($environment, $mounts, self::SECONDS_LIMIT);

                    return $this->keepPacked($result, $work, $staged);
                } finally {
                    $this->files->chmod($file, self::PRIVATE_FILE);

                    $this->files->deleteDirectory($work);
                }
            }
        }

        return new None();
    }

    /**
     * A temporary output folder writable by the transfer container.
     */
    private function workFolder(string $staged): string
    {
        $work = "{$staged}/pack-".Str::ulid();

        $this->files->ensureDirectoryExists($work, self::WRITABLE_STAGE);

        $this->files->chmod($work, self::WRITABLE_STAGE);

        return $work;
    }

    /**
     * Whether Git ended well, gave a commit and left the bundle.
     *
     * @param  ContainerResult  $result
     * @param  string  $commit
     * @param  string  $file
     * @return bool
     */
    private function isPacked(ContainerResult $result, string $commit, string $file): bool
    {
        return $result->hasExitedWith(0) && self::isCommit($commit) && $this->files->isFile($file);
    }

    /**
     * Saves the bundle that passed Git's checks and records its final size and digest.
     *
     * @param  ContainerResult  $result
     * @param  string  $work
     * @param  string  $staged
     * @return Option<PackedBundle>
     */
    private function keepPacked(ContainerResult $result, string $work, string $staged): Option
    {
        $commit = trim($result->output);
        $file = $this->bundles->pathOf($work);
        $output = $this->bundles->pathOf($staged);

        if (! $this->isPacked($result, $commit, $file) || ! $this->files->move($file, $output)) {
            return new None();
        }

        $manifest = BundleManifestData::validateAndCreate([
            'bytes' => $this->files->size($output),
            'digest' => $this->files->hash($output, 'sha256'),
        ]);

        return new Some(new PackedBundle($commit, $manifest));
    }

    /**
     * The branch, the staged file and the private paths to refuse.
     */
    private function environment(ProjectBundleContract $bundle): EnvironmentVariableBag
    {
        $private = implode("\n", $this->providers->privateFiles());

        return new EnvironmentVariableBag()
            ->with('BRANCH', $bundle->branch)
            ->with('BUNDLE', self::BUNDLE)
            ->with('STORE', self::STORE)
            ->with('PRIVATE_FILES', $private);
    }

    /**
     * The mount where verified bundles share the project's Git objects.
     */
    private function storeMount(ProjectBundleContract $bundle): Mount
    {
        $path = $this->bundles->openStore($bundle->projectId);

        return Mount::writable($path, self::STORE);
    }

    /**
     * Whether Git printed a full object id.
     */
    private static function isCommit(string $commit): bool
    {
        return preg_match('/\A(?:[a-f0-9]{40}|[a-f0-9]{64})\z/', $commit) === 1;
    }
}
