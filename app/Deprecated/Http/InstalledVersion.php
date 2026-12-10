<?php

declare(strict_types=1);

namespace App\Deprecated\Http;

use App\Deprecated\Http\Contracts\InstalledVersion as InstalledVersionContract;
use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Dtos\FilePath;
use App\Deprecated\Support\Files\Enums\RootFolder;
use Illuminate\Contracts\Cache\Repository as Cache;
use Illuminate\Process\Factory as ProcessFactory;

/**
 * Which version of the journal runs here: the release tag of a commit on main, else the short commit hash, read from
 * storage/installation/installed-version where the updater keeps it, or from git in a checkout. It is cached until the
 * updater clears it after an install.
 *
 * @deprecated
 */
final readonly class InstalledVersion implements InstalledVersionContract
{
    public const string CACHE_KEY = 'installed-version';

    private const int DIGEST_LENGTH = 9;

    /**
     * How long a checkout's commit is kept before it is read again.
     */
    private const int CHECKOUT_SECONDS = 60;

    public function __construct(
        private FileService $files,
        private ProcessFactory $process,
        private Cache $cache,
    ) {}

    /**
     * The tag on main, else the commit: kept until the next update forgets it, or for a minute in a checkout, whose
     * commit moves with every commit made in it.
     */
    public function label(): string
    {
        $installed = $this->files->pathIn(RootFolder::Project, base_path('storage/installation/installed-version'));

        if ($this->files->exists($installed)) {
            return $this->cache->rememberForever(self::CACHE_KEY, fn () => $this->installedLabel($installed));
        }

        return $this->cache->remember(self::CACHE_KEY, self::CHECKOUT_SECONDS, $this->checkoutLabel(...));
    }

    private function installedLabel(FilePath $installed): string
    {
        [$commit, $branch, $tag] = array_pad(explode("\n", trim($this->files->read($installed))), 3, '');

        return $this->labelOf($commit, $branch, $tag);
    }

    private function checkoutLabel(): string
    {
        $commit = $this->gitOutput('rev-parse', 'HEAD') ?? 'unknown';
        $branch = $this->gitOutput('rev-parse', '--abbrev-ref', 'HEAD');
        $tag = $this->gitOutput('describe', '--tags', '--exact-match', 'HEAD');

        return $this->labelOf($commit, $branch, $tag);
    }

    /**
     * The tag of a commit on main that has one, else the commit's first characters.
     */
    private function labelOf(string $commit, string|null $branch = null, string|null $tag = null): string
    {
        if ($this->isTaggedMainBuild($branch, $tag)) {
            return $tag;
        }

        return substr($commit, 0, self::DIGEST_LENGTH);
    }

    /**
     * What git answers in the checkout, asked of git itself since the files layer keeps .git closed; none when it
     * cannot answer.
     */
    private function gitOutput(string ...$arguments): string|null
    {
        $git = $this->process->newPendingProcess()->run(['git', '-C', base_path(), ...$arguments]);

        if (! $git->successful()) {
            return null;
        }

        return trim($git->output());
    }

    /** @phpstan-assert-if-true !=null $tag */
    private function isTaggedMainBuild(string|null $branch = null, string|null $tag = null): bool
    {
        return $branch === 'main' && $tag !== null && $tag !== '';
    }
}
