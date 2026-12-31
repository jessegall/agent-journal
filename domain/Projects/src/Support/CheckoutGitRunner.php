<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\ContainerResult;
use App\Engine\Docker\Dto\ContainerStart;
use App\Engine\Docker\Dto\EnvironmentVariableBag;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Docker\Dto\MountSource;
use App\Engine\Docker\Dto\ShortLivedContainer;
use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use App\Engine\Git\RemoteSettingsReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\SystemLog\Data\RecordSystemLogEntryData;
use Domain\Projects\Data\MoveProjectBranchData;
use Domain\Projects\Data\StorageContentsData;
use Domain\Projects\Dto\CheckoutSettings;
use Domain\Projects\Dto\CheckoutStart;
use Domain\Projects\Dto\GitFolder;
use Domain\Projects\Dto\WorktreeRemains;
use Domain\Projects\Dto\WorktreeState;
use Domain\Projects\Enums\BranchMoveOutcome;
use Domain\Projects\Exceptions\ProjectRefused;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;
use Psr\Log\LoggerInterface;

/**
 * Reads where a folder of the agents' Docker starts, or makes a separate copy of it in a volume, in a short-lived container.
 */
#[Scoped]
final readonly class CheckoutGitRunner
{
    private const string IMAGE = 'journal-checkout';

    private const string DOCKERFILE = 'domain/Projects/resources/checkout/Dockerfile';

    /**
     * What the name of a folder starts with that holds what is fetched now, among those of the transfers.
     */
    public const string FETCH_PREFIX = 'fetch-';

    private const string COPY_FOLDER = '/copy';

    /**
     * Where the containers see what was fetched, apart from the repository.
     */
    private const string FETCHED_FOLDER = '/fetched';

    /**
     * Where the container that adds a worktree sees the clean copies of its repository.
     */
    private const string CLEAN_FOLDER = '/clean';

    /**
     * Where the container that adds a worktree sees the project's folder, for the extra files it takes from there.
     */
    private const string EXTRA_FOLDER = '/project-files';

    /**
     * The new commits of a remote, as one file without settings and hooks.
     */
    private const string BUNDLE = self::FETCHED_FOLDER.'/new.bundle';

    /**
     * What lets the user of the agents, as whom the container works, write in the folder.
     */
    private const int WRITABLE_BY_AGENTS = 0777;

    /**
     * The name under which the container reaches the journal.
     */
    private const string JOURNAL_HOST = 'journal';

    private const int SECONDS_LIMIT = 900;

    /**
     * How long the commit and branch of a folder may take to read; more means that something in it holds Git up.
     */
    private const int READ_SECONDS_LIMIT = 120;

    /**
     * Longer than the script waits for the remote, so it always answers with what the repository has.
     */
    private const int NEWEST_SECONDS_LIMIT = 120;

    private const int EXIT_NO_GIT = 3;

    private const int EXIT_NO_COMMIT = 4;

    /**
     * The worktree holds something else than its owner agreed to lose.
     */
    private const int EXIT_NOT_AGREED = 6;

    /**
     * The codes that say something about the folder, so another try would end the same.
     */
    private const array ANSWERS = [0, self::EXIT_NO_GIT, self::EXIT_NO_COMMIT];

    /**
     * What a job has done to make a folder ready, which it can do again.
     */
    private const array REPEATED_MODES = ['read', 'holds', 'newest', 'forward', 'copy', 'worktree', 'settings'];

    private const int MOST_TRIES = 3;

    private const int LOGGED_CHARACTERS = 1000;

    private const string CHANGED = 'changed ';

    private const string LOOSE = 'loose ';

    private const string UNMERGED = 'unmerged ';

    private const string SIZE = 'size ';

    /**
     * @param  ShortLivedContainerRunner  $containers
     * @param  AccountProviderRegistry  $providers
     * @param  Filesystem  $files
     * @param  RemoteSettingsReader  $remotes
     * @param  TransferContainer  $transfers
     * @param  string  $journalAddress
     * @param  string  $transfersFolder
     * @param  LoggerInterface  $log
     * @param  Option<string>  $actorId  the agent the folder is made ready for; none for any other work
     */
    public function __construct(
        private ShortLivedContainerRunner $containers,
        private AccountProviderRegistry $providers,
        private Filesystem $files,
        private RemoteSettingsReader $remotes,
        private TransferContainer $transfers,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
        #[Config('projects.transfers_folder')]
        private string $transfersFolder,
        private LoggerInterface $log,
        private Option $actorId = new None(),
    ) {}

    /**
     * The runner whose failures name the agent the folder is made ready for.
     */
    public function forAgent(string $actorId): self
    {
        return clone ($this, ['actorId' => new Some($actorId)]);
    }

    /**
     * The commit and branch the folder holds now; a worktree is refused unless it is still the locked worktree of its
     * repository on its branch.
     */
    public function read(GitFolder $folder): CheckoutStart
    {
        $environment = new EnvironmentVariableBag();
        $result = $this->run($folder->readMode, $folder, [], $environment, self::READ_SECONDS_LIMIT);

        return self::reportOf($result);
    }

    /**
     * Refuses a commit the repository of the folder lacks.
     *
     * @param  GitFolder  $folder
     * @param  string  $commit
     * @param  string  $project  the name of the project the refusal is about
     *
     * @throws ProjectRefused when the commit is not there or the repository could not be read
     */
    public function requireCommit(GitFolder $folder, string $commit, string $project): void
    {
        $environment = new EnvironmentVariableBag()->with('COMMIT', $commit);
        $result = $this->run('holds', $folder, [], $environment, self::READ_SECONDS_LIMIT);

        if ($result->hasExitedWith(self::EXIT_NO_COMMIT)) {
            throw ProjectRefused::commitNotFound($commit, $project);
        }

        if (! $result->hasExitedWith(0)) {
            throw ProjectRefused::checkoutNotPrepared();
        }
    }

    /**
     * The newest commit of the branch the repository stands on at the remote, as the agent may read it. A remote that does
     * not answer leaves the commit the repository has.
     *
     * @param  GitFolder  $repository
     * @param  string  $actorId
     * @param  Option<string>  $remote  where the journal keeps it; none for a project without one
     * @return CheckoutStart
     */
    public function newestOf(GitFolder $repository, string $actorId, Option $remote = new None()): CheckoutStart
    {
        return $this->forAgent($actorId)->refresh('newest', $repository, $actorId, $remote);
    }

    /**
     * Moves the branch of the repository from the expected commit to a later one, with the files of a folder that
     * stands on it.
     */
    public function moveBranch(GitFolder $repository, MoveProjectBranchData $move): BranchMoveOutcome
    {
        $environment = new EnvironmentVariableBag()
            ->with('BRANCH', $move->branch)
            ->with('FROM', $move->fromCommit)
            ->with('TO', $move->toCommit);

        $result = $this->run('move', $repository->writable(), [], $environment);

        return BranchMoveOutcome::fromPrinted($result->output);
    }

    /**
     * Moves the repository to the newest commit of its branch at the remote, as the agent may read it, and gives where it
     * stands. One with changed files or commits of its own stays as it is.
     *
     * @param  GitFolder  $repository
     * @param  string  $actorId
     * @param  Option<string>  $remote  where the journal keeps it; none for a project without one
     * @return CheckoutStart
     */
    public function forward(GitFolder $repository, string $actorId, Option $remote = new None()): CheckoutStart
    {
        return $this->forAgent($actorId)->refresh('forward', $repository, $actorId, $remote);
    }

    /**
     * Runs the script in the mode on the repository with the commits that were fetched for it before. The folder may be
     * written by agents, so it is worked in without a network and without a key.
     *
     * @param  string  $mode
     * @param  GitFolder  $repository
     * @param  string  $actorId
     * @param  Option<string>  $remote
     * @return CheckoutStart
     */
    private function refresh(
        string $mode,
        GitFolder $repository,
        string $actorId,
        Option $remote = new None(),
    ): CheckoutStart {
        $start = $this->readWithFirstCommit($repository);
        $folder = "{$this->transfersFolder}/".self::FETCH_PREFIX.Str::ulid();

        $this->files->ensureDirectoryExists($folder);

        $this->files->chmod($folder, self::WRITABLE_BY_AGENTS);

        try {
            $isUnread = $this->failsToFetch($folder, $repository, $start, $actorId, $remote);

            $environment = new EnvironmentVariableBag()->with('BUNDLE', self::BUNDLE);
            $mounts = [Mount::readOnly($folder, self::FETCHED_FOLDER)];
            $result = $this->run($mode, $repository->writable(), $mounts, $environment);
        } finally {
            $this->files->deleteDirectory($folder);
        }

        $reached = self::reportOf($result);

        if ($isUnread) {
            return $reached->withUnreadRemote();
        }

        return $reached;
    }

    /**
     * Where the repository stands, after the first commit was made in one the journal keeps that had none.
     */
    private function readWithFirstCommit(GitFolder $repository): CheckoutStart
    {
        $start = $this->read($repository);

        foreach ($repository->keptVolume as $volume) {
            if ($start->commit->isEmpty()) {
                $this->startRepository($volume);

                return $this->read($repository);
            }
        }

        return $start;
    }

    /**
     * Makes the Git repository and its first commit in the volume; one that has a commit stays as it is.
     */
    private function startRepository(string $volume): void
    {
        $environment = new EnvironmentVariableBag()
            ->with('MODE', 'clone')
            ->with('TARGET', TransferContainer::TARGET_FOLDER);

        $mounts = [Mount::writable($volume, TransferContainer::TARGET_FOLDER)];

        if (! $this->transfers->run($environment, $mounts, self::READ_SECONDS_LIMIT)->hasExitedWith(0)) {
            throw ProjectRefused::repositoryNotStarted();
        }
    }

    /**
     * Whether the remote could not be read. Its new commits are written into the folder by a container that never works in
     * the repository: it alone has the network and the key, and reads no more of the repository than its objects.
     *
     * @param  string  $folder
     * @param  GitFolder  $repository
     * @param  CheckoutStart  $start
     * @param  string  $actorId
     * @param  Option<string>  $remote
     * @return bool
     */
    private function failsToFetch(
        string $folder,
        GitFolder $repository,
        CheckoutStart $start,
        string $actorId,
        Option $remote = new None(),
    ): bool {
        foreach ($remote as $address) {
            foreach ($start->branchWithCommit() as [$branch, $commit]) {
                $environment = $this->remotes->environmentForRemote($address, $actorId)
                    ->merge($repository->environment())
                    ->with('MODE', 'fetch')
                    ->with('REMOTE', $address)
                    ->with('BRANCH', $branch)
                    ->with('KNOWN', $commit)
                    ->with('BUNDLE', self::BUNDLE);

                $mounts = [...$repository->mounts, Mount::writable($folder, self::FETCHED_FOLDER)];

                $containerStart = ContainerStart::shortLived(self::IMAGE, $environment, $mounts)
                    ->withHosts([self::JOURNAL_HOST => $this->journalAddress]);

                $container = new ShortLivedContainer($containerStart, self::NEWEST_SECONDS_LIMIT)
                    ->builtFrom(self::DOCKERFILE);

                $result = $this->containers->run($container);

                return ! $result->hasExitedWith(0) || CheckoutStart::fromReport($result->output)->isRemoteUnread;
            }
        }

        return false;
    }

    /**
     * Makes the copy of the source in the volume, on a branch named from the given name, and gives where it starts.
     *
     * @param  GitFolder  $source
     * @param  string  $volume
     * @param  string  $branch
     * @param  GitFolder  $source
     * @param  string  $volume
     * @param  string  $branch
     * @param  list<string>  $extraFiles
     * @return CheckoutStart
     * @return CheckoutStart
     *
     * @throws ProjectRefused when the source has no Git repository or no commit
     */
    public function copy(GitFolder $source, string $volume, string $branch, array $extraFiles): CheckoutStart
    {
        $environment = self::withExtraFiles(new EnvironmentVariableBag()->with('BRANCH', $branch), $extraFiles);
        $mounts = [Mount::writable($volume, self::COPY_FOLDER)];
        $result = $this->run('copy', $source, $mounts, $environment);

        foreach ($source->keptVolume as $kept) {
            if (self::lacksCommit($result)) {
                $this->startRepository($kept);

                return self::reportOf($this->run('copy', $source, $mounts, $environment));
            }
        }

        return self::reportOf($result);
    }

    /**
     * Adds the worktree in its empty volume, on its branch at the base commit, with Git settings of its own, and gives where
     * it starts; one added before is only checked.
     *
     * @param  GitFolder  $worktree
     * @param  string  $base
     * @param  CheckoutSettings  $settings
     * @param  string  $cleanVolume  the volume with clean copies of the repository
     * @param  list<string>  $extraFiles
     * @param  Option<MountSource>  $projectFolder  where the extra files are, none without any
     * @return CheckoutStart
     *
     * @throws ProjectRefused when the base commit is not in the repository or the worktree is not the one asked for
     */
    public function addWorktree(
        GitFolder $worktree,
        string $base,
        string $project,
        CheckoutSettings $settings,
        string $cleanVolume,
        array $extraFiles,
        Option $projectFolder = new None(),
    ): CheckoutStart {
        $environment = $settings->environment()->with('BASE', $base)->with('CLEAN', self::CLEAN_FOLDER);
        $mounts = [Mount::writable($cleanVolume, self::CLEAN_FOLDER)];

        foreach ($projectFolder as $folder) {
            $mounts[] = $folder->readOnlyAt(self::EXTRA_FOLDER);

            $environment = self::withExtraFiles($environment, $extraFiles)->with('EXTRA_FOLDER', self::EXTRA_FOLDER);
        }

        $result = $this->run('worktree', $worktree->writable(), $mounts, $environment);

        if ($result->hasExitedWith(self::EXIT_NO_COMMIT)) {
            throw ProjectRefused::commitNotFound($base, $project);
        }

        return self::reportOf($result);
    }

    /**
     * Removes the worktree's registration from its repository, which keeps its branch; one removed before is done.
     *
     * @param  GitFolder  $worktree
     * @param  string  $agreedFingerprint  what its owner agreed to lose
     *
     * @throws ProjectRefused when the worktree is not the one asked for, or holds something else
     */
    public function removeWorktree(GitFolder $worktree, string $agreedFingerprint): void
    {
        $environment = new EnvironmentVariableBag()->with('AGREED', $agreedFingerprint);
        $result = $this->run('unregister', $worktree->writable(), [], $environment);

        if ($result->hasExitedWith(0)) {
            return;
        }

        if ($result->hasExitedWith(self::EXIT_NOT_AGREED)) {
            throw ProjectRefused::filesChangedSinceLooked();
        }

        throw ProjectRefused::worktreeNotRemoved();
    }

    /**
     * Whether the checkout has Git settings of its own now in the repository of the folder; false for a folder without one.
     */
    public function layOutSettings(GitFolder $folder, CheckoutSettings $settings): bool
    {
        $environment = $settings->environment();
        $result = $this->run('settings', $folder->writable(), [], $environment, self::READ_SECONDS_LIMIT);

        if (! $result->hasExitedWith(0)) {
            throw ProjectRefused::checkoutNotPrepared();
        }

        return CheckoutStart::fromReport($result->output)->hasSettings;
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

        return self::stateIn($result);
    }

    /**
     * What only the worktree holds, with all that would be lost with it.
     *
     * @param  GitFolder  $worktree
     * @return WorktreeRemains
     *
     * @throws ProjectRefused when Git could not say it
     */
    public function remainsOf(GitFolder $worktree): WorktreeRemains
    {
        $result = $this->run('left', $worktree, [], new EnvironmentVariableBag());

        return new WorktreeRemains(self::stateIn($result), self::contentsReportOf($result));
    }

    /**
     * What only the worktree holds, as the script printed it.
     */
    private static function stateIn(ContainerResult $result): WorktreeState
    {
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

        $lines = explode("\n", $result->output);
        $contents = array_filter($lines, self::isAboutContents(...));
        $printed = implode("\n", $contents);

        return StorageContentsData::fromPrinted($printed);
    }

    /**
     * Whether the line is about what would be lost, and not about what only a worktree holds.
     */
    private static function isAboutContents(string $line): bool
    {
        return ! str_starts_with($line, self::LOOSE) && ! str_starts_with($line, self::UNMERGED);
    }

    /**
     * The values with the extra files the copy takes, one on each line; unchanged without any.
     *
     * @param  EnvironmentVariableBag  $environment
     * @param  list<string>  $extraFiles
     * @return EnvironmentVariableBag
     */
    private static function withExtraFiles(
        EnvironmentVariableBag $environment,
        array $extraFiles,
    ): EnvironmentVariableBag {
        if ($extraFiles === []) {
            return $environment;
        }

        return $environment->with('EXTRA_FILES', implode("\n", $extraFiles));
    }

    /**
     * How the script ended in the mode, with the folder mounted as it says beside the other mounts, and no network.
     *
     * @param  string  $mode
     * @param  GitFolder  $folder
     * @param  list<Mount>  $mounts
     * @param  EnvironmentVariableBag  $environment
     * @param  int  $secondsLimit
     * @return ContainerResult
     */
    private function run(
        string $mode,
        GitFolder $folder,
        array $mounts,
        EnvironmentVariableBag $environment,
        int $secondsLimit = self::SECONDS_LIMIT,
    ): ContainerResult {
        $wholeEnvironment = $folder->environment()->merge($environment)->with('MODE', $mode);

        if (in_array($mode, ['copy', 'worktree'], true)) {
            $guides = $this->projectGuides();
            $wholeEnvironment = $wholeEnvironment->with('PROJECT_GUIDES', $guides);
        }

        $allMounts = [...$folder->mounts, ...$mounts];
        $start = ContainerStart::shortLived(self::IMAGE, $wholeEnvironment, $allMounts)->withoutNetwork();
        $container = new ShortLivedContainer($start, $secondsLimit)->builtFrom(self::DOCKERFILE);
        $tries = in_array($mode, self::REPEATED_MODES, true) ? self::MOST_TRIES : 1;

        return $this->runUntilDone($container, $mode, $tries);
    }

    /**
     * What the container gave, run again when Git failed for a reason of the moment, such as a busy disk; the script goes on
     * with what it finds. What Git printed goes in the log, as the user only reads that it failed.
     */
    private function runUntilDone(ShortLivedContainer $container, string $mode, int $triesLeft): ContainerResult
    {
        $result = $this->containers->run($container);
        $isDone = array_any(self::ANSWERS, $result->hasExitedWith(...));

        if ($isDone) {
            return $result;
        }

        $this->log->warning('Git failed in a folder of a project.', [
            'mode' => $mode,
            'agent' => $this->actorId->getOrElse(null),
            'exitCode' => $result->exitCode->getOrElse(null),
            'printed' => Str::limit($result->printed(), self::LOGGED_CHARACTERS),
            RecordSystemLogEntryData::COULD_NOT_WORK => true,
        ]);

        if ($triesLeft === 1) {
            return $result;
        }

        return $this->runUntilDone($container, $mode, $triesLeft - 1);
    }

    /**
     * The guide rules contributed by every registered driver.
     */
    private function projectGuides(): string
    {
        $guides = [];

        foreach ($this->providers->all() as $provider) {
            $guides[] = $this->files->get($provider->files()->projectGuidesFile());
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
     * Whether the script ended on a folder without Git or without a commit.
     */
    private static function lacksCommit(ContainerResult $result): bool
    {
        return $result->hasExitedWith(self::EXIT_NO_GIT) || $result->hasExitedWith(self::EXIT_NO_COMMIT);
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
