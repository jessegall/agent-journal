<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Domains\Contracts\Journal;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Domain\Projects\Contracts\RemoteSettingsSource;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Dto\CheckoutStart;
use Domain\Projects\Dto\GitFolder;
use Domain\Projects\Dto\WorktreeState;
use Domain\Projects\Exceptions\ProjectRefused;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;

/**
 * Reads where a folder of the agents' Docker starts, or makes a separate copy of it in a volume, in a short-lived container.
 */
final readonly class CheckoutGitRunner
{
    private const string IMAGE = 'journal-checkout';

    private const string DOCKERFILE = 'domain/Projects/resources/checkout/Dockerfile';

    private const string COPY_FOLDER = '/copy';

    /**
     * The name under which the container reaches the journal.
     */
    private const string JOURNAL_HOST = 'journal';

    private const int SECONDS_LIMIT = 900;

    /**
     * Longer than the script waits for the remote, so it always answers with what the repository has.
     */
    private const int NEWEST_SECONDS_LIMIT = 120;

    private const int EXIT_NO_GIT = 3;

    private const int EXIT_NO_COMMIT = 4;

    private const string CHANGED = 'changed ';

    private const string LOOSE = 'loose ';

    private const string UNMERGED = 'unmerged ';

    private const string SIZE = 'size ';

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private AccountProviderRegistry $providers,
        private Filesystem $files,
        private Journal $journal,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
    ) {}

    /**
     * The commit and branch the folder holds now; a worktree is refused unless it is still the locked worktree of its
     * repository on its branch.
     */
    public function read(GitFolder $folder): CheckoutStart
    {
        $result = $this->run($folder->readMode, $folder, [], new EnvironmentVariableBag());

        return self::reportOf($result);
    }

    /**
     * The newest commit of the branch the repository stands on, read from its remote as the agent may read it. A remote
     * that does not answer leaves the commit the repository has.
     */
    public function newestOf(GitFolder $repository, string $actorId): CheckoutStart
    {
        return $this->runWithRemote('newest', $repository, $actorId);
    }

    /**
     * Moves the repository to the newest commit of its branch at the remote, as the agent may read it, and gives where it
     * stands. One with changed files or commits of its own stays as it is.
     */
    public function forward(GitFolder $repository, string $actorId): CheckoutStart
    {
        return $this->runWithRemote('forward', $repository, $actorId);
    }

    /**
     * Runs the script in the mode on the repository, with its remote within reach of the agent.
     */
    private function runWithRemote(string $mode, GitFolder $repository, string $actorId): CheckoutStart
    {
        $folder = $repository->writable();
        $environment = $folder->environment()->merge($this->remoteSettingsFor($actorId))->with('MODE', $mode);

        $start = ContainerStart::shortLived(self::IMAGE, $environment, $folder->mounts)
            ->withHosts([self::JOURNAL_HOST => $this->journalAddress]);

        $result = $this->containers->resultOfBuild(self::DOCKERFILE, $start, self::NEWEST_SECONDS_LIMIT);

        return self::reportOf($result);
    }

    /**
     * The settings of Git to read a remote for the agent, in the variables Git reads settings from.
     */
    private function remoteSettingsFor(string $actorId): EnvironmentVariableBag
    {
        $settings = [];

        foreach ($this->journal->extensions()->implementing(RemoteSettingsSource::class)->make() as $source) {
            $settings = [...$settings, ...$source->settingsFor($actorId)];
        }

        $environment = new EnvironmentVariableBag()->with('GIT_CONFIG_COUNT', (string) count($settings));

        foreach (array_keys($settings) as $number => $name) {
            $environment = $environment
                ->with("GIT_CONFIG_KEY_{$number}", $name)
                ->with("GIT_CONFIG_VALUE_{$number}", $settings[$name]);
        }

        return $environment;
    }

    /**
     * Makes the copy of the source in the volume, on a branch named from the given name, and gives where it starts.
     *
     * @param  GitFolder  $source
     * @param  string  $volume
     * @param  string  $branch
     * @return CheckoutStart
     *
     * @throws ProjectRefused when the source has no Git repository or no commit
     */
    public function copy(GitFolder $source, string $volume, string $branch): CheckoutStart
    {
        $environment = new EnvironmentVariableBag()->with('BRANCH', $branch);
        $result = $this->run('copy', $source, [Mount::writable($volume, self::COPY_FOLDER)], $environment);

        return self::reportOf($result);
    }

    /**
     * Adds the worktree in its empty volume, on its branch at the base commit, and gives where it starts; one added before
     * is only checked.
     *
     * @param  GitFolder  $worktree
     * @param  string  $base
     * @return CheckoutStart
     *
     * @throws ProjectRefused when the base commit is not in the repository or the worktree is not the one asked for
     */
    public function addWorktree(GitFolder $worktree, string $base): CheckoutStart
    {
        $environment = new EnvironmentVariableBag()->with('BASE', $base);
        $result = $this->run('worktree', $worktree->writable(), [], $environment);

        return self::reportOf($result);
    }

    /**
     * Removes the worktree's registration from its repository, which keeps its branch; one removed before is done.
     *
     * @param  GitFolder  $worktree
     *
     * @throws ProjectRefused when the worktree is not the one asked for
     */
    public function removeWorktree(GitFolder $worktree): void
    {
        $result = $this->run('unregister', $worktree->writable(), [], new EnvironmentVariableBag());

        if ($result->hasExitedWith(0)) {
            return;
        }

        throw ProjectRefused::worktreeNotRemoved();
    }

    /**
     * The files of the folder or volume that changed since its last commit, new ones included, by their paths in it.
     *
     * @param  GitFolder  $folder
     * @return list<string>
     */
    public function changedFiles(GitFolder $folder): array
    {
        $result = $this->run('status', $folder, [], new EnvironmentVariableBag());

        return self::linesOf($result, self::CHANGED);
    }

    /**
     * What only the worktree holds: its loose files, and its commits whose change is on no other branch.
     *
     * @param  GitFolder  $worktree
     * @return WorktreeState
     *
     * @throws ProjectRefused when Git could not say it
     */
    public function stateOf(GitFolder $worktree): WorktreeState
    {
        $result = $this->run('unmerged', $worktree, [], new EnvironmentVariableBag());

        return new WorktreeState(self::linesOf($result, self::LOOSE), self::linesOf($result, self::UNMERGED));
    }

    /**
     * How many bytes the folder or volume takes, with all that Git ignores in it.
     *
     * @param  GitFolder  $folder
     * @return int
     *
     * @throws ProjectRefused when it could not be read
     */
    public function sizeOf(GitFolder $folder): int
    {
        $result = $this->run('size', $folder, [], new EnvironmentVariableBag());

        return (int) implode(self::linesOf($result, self::SIZE));
    }

    /**
     * What would be lost with the folder or volume: its changed, new and ignored files, other branches, stash and commits
     * only the reflog still lists.
     */
    public function contentsOf(GitFolder $folder): StorageContentsData
    {
        $result = $this->run('contents', $folder, [], new EnvironmentVariableBag());

        return self::contentsReportOf($result);
    }

    /**
     * The contents the script printed; a refusal when Git failed.
     */
    private static function contentsReportOf(ContainerResult $result): StorageContentsData
    {
        if (! $result->hasExitedWith(0)) {
            throw ProjectRefused::changesUnread();
        }

        return StorageContentsData::fromPrinted($result->output);
    }

    /**
     * How the script ended in the mode, with the folder mounted as it says beside the other mounts, and no network.
     *
     * @param  string  $mode
     * @param  GitFolder  $folder
     * @param  list<Mount>  $mounts
     * @param  EnvironmentVariableBag  $environment
     * @return ContainerResult
     */
    private function run(
        string $mode,
        GitFolder $folder,
        array $mounts,
        EnvironmentVariableBag $environment,
    ): ContainerResult {
        $wholeEnvironment = $folder->environment()->merge($environment)->with('MODE', $mode);

        if (in_array($mode, ['copy', 'worktree'], true)) {
            $guides = $this->projectGuides();
            $wholeEnvironment = $wholeEnvironment->with('PROJECT_GUIDES', $guides);
        }

        return $this->containers->resultWithoutNetwork(self::IMAGE, self::DOCKERFILE, $wholeEnvironment, [
            ...$folder->mounts,
            ...$mounts,
        ], self::SECONDS_LIMIT);
    }

    /**
     * The guide rules contributed by every registered driver.
     */
    private function projectGuides(): string
    {
        $guides = [];

        foreach ($this->providers->all() as $provider) {
            $guides[] = $this->files->get($provider->projectGuidesFile());
        }

        return implode("\n", $guides);
    }

    /**
     * What stands behind the word on the lines the script printed that start with it; a refusal when Git failed.
     *
     * @param  ContainerResult  $result
     * @param  string  $word
     * @return list<string>
     */
    private static function linesOf(ContainerResult $result, string $word): array
    {
        if (! $result->hasExitedWith(0)) {
            throw ProjectRefused::changesUnread();
        }

        $lines = explode("\n", $result->output);
        $found = array_filter($lines, str_starts_with(?, $word));

        $names = array_map(static fn (string $line): string => substr($line, strlen($word)), $found);

        return array_values($names);
    }

    /**
     * Where the folder starts, as the script printed it; a refusal when it has no Git, no commit, or Git failed.
     */
    private static function reportOf(ContainerResult $result): CheckoutStart
    {
        return match (true) {
            $result->hasExitedWith(0) => CheckoutStart::fromReport($result->output),
            $result->hasExitedWith(self::EXIT_NO_GIT) => throw ProjectRefused::noGit(),
            $result->hasExitedWith(self::EXIT_NO_COMMIT) => throw ProjectRefused::emptyRepository(),
            default => throw ProjectRefused::checkoutNotPrepared(),
        };
    }
}
