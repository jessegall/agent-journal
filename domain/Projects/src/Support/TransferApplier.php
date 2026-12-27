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
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Config;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;

/**
 * Moves the files of a transfer through the agents' Docker: writes those a machine sent into a volume, or packs those a
 * machine gets, in the shared uploads folder.
 */
final readonly class TransferApplier
{
    private const string IMAGE = 'journal-file-transfer';

    private const string DOCKERFILE = 'domain/Projects/resources/file-transfer/Dockerfile';

    private const string TARGET_FOLDER = '/target';

    private const string STAGED_FOLDER = '/staged';

    /**
     * The chosen paths of a transfer, one a line, in its staged folder.
     */
    private const string PATHS_FILE = 'paths';

    /**
     * The archive of a transfer's files, in its staged folder.
     */
    private const string ARCHIVE_FILE = 'files.tar';

    /**
     * The Git bundle of the machine's history, in the transfer's staged folder.
     */
    private const string BUNDLE_FILE = 'history.bundle';

    /**
     * The name under which the container reaches the journal.
     */
    private const string JOURNAL_HOST = 'journal';

    private const int SECONDS_LIMIT = 600;

    /**
     * The most seconds the remote's branches are read for.
     */
    private const int BRANCHES_SECONDS_LIMIT = 60;

    /**
     * How many minutes a folder of a fetch is left alone; a fetch that still runs is much younger.
     */
    private const int FETCH_MINUTES = 60;

    private const int WRITABLE_BY_AGENTS = 0666;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private Filesystem $files,
        private AccountProviderRegistry $providers,
        private RemoteSettingsReader $remotes,
        #[Config('projects.transfers_folder')]
        private string $transfersFolder,
        #[Config('journal.docker.journal_address')]
        private string $journalAddress,
    ) {}

    /**
     * Keeps what the machine sent for a transfer where the agents' Docker reads it: the chosen paths one a line, and the
     * archive of those the machine still has.
     *
     * @param  string  $transferId
     * @param  list<string>  $paths
     * @param  Option<UploadedFile>  $archive
     * @return void
     */
    public function stage(string $transferId, array $paths, Option $archive = new None()): void
    {
        $folder = $this->stagedFolderOf($transferId);
        $pathLines = implode("\n", $paths)."\n";

        $this->files->put("{$folder}/".self::PATHS_FILE, $pathLines);

        foreach ($archive as $uploaded) {
            $uploaded->move($folder, self::ARCHIVE_FILE);
        }
    }

    /**
     * Keeps the git bundle of the machine's history where the agents' Docker reads it.
     */
    public function stageHistory(string $transferId, UploadedFile $bundle): void
    {
        $bundle->move($this->stagedFolderOf($transferId), self::BUNDLE_FILE);
    }

    /**
     * Whether the transfer's files were written into the volume: each chosen path from the archive, or deleted when the
     * archive does not hold it.
     */
    public function apply(string $transferId, string $volume): bool
    {
        $environment = new EnvironmentVariableBag()
            ->with('ARCHIVE', self::STAGED_FOLDER.'/'.self::ARCHIVE_FILE)
            ->with('PATHS', self::STAGED_FOLDER.'/'.self::PATHS_FILE);

        return $this->hasWrittenInto($volume, 'apply', $transferId, $environment);
    }

    /**
     * Whether the chosen files of the storage were packed for the machine to download.
     */
    public function pack(string $transferId, MountSource $source): bool
    {
        $this->files->put($this->archiveOf($transferId), contents: '');

        $this->files->chmod($this->archiveOf($transferId), self::WRITABLE_BY_AGENTS);

        $environment = new EnvironmentVariableBag()
            ->with('SOURCE', self::TARGET_FOLDER)
            ->with('ARCHIVE', self::STAGED_FOLDER.'/'.self::ARCHIVE_FILE)
            ->with('PATHS', self::STAGED_FOLDER.'/'.self::PATHS_FILE);

        return $this->hasRun('pack', $environment, [
            $source->readOnlyAt(self::TARGET_FOLDER),
            Mount::writable($this->stagedFolderOf($transferId), self::STAGED_FOLDER),
        ]);
    }

    /**
     * Whether the volume became a clone of the remote on the branch at the commit, or an empty repository when there is
     * no remote. It is one of the steps with a network, and it sees no transfer.
     *
     * @param  string  $volume
     * @param  bool  $isPushable  whether a plain push from the clone reaches the remote
     * @param  Option<string>  $remote
     * @param  Option<string>  $commit
     * @param  Option<string>  $branch  the remote's default branch when none is given
     * @param  Option<string>  $readerId  who reads the remote; a public one alone when nobody is given
     * @return bool
     */
    public function cloneInto(
        string $volume,
        bool $isPushable,
        Option $remote = new None(),
        Option $commit = new None(),
        Option $branch = new None(),
        Option $readerId = new None(),
    ): bool {
        $environment = self::cloneEnvironmentOf($remote, $commit, $branch);

        if (! $isPushable) {
            $environment = $environment->with('WITHOUT_PUSH', 'yes');
        }

        $mount = Mount::writable($volume, self::TARGET_FOLDER);

        foreach ($remote as $address) {
            foreach ($readerId as $actorId) {
                $environment = $environment->merge($this->remotes->environmentForRemote($address, $actorId));
            }
        }

        return $this->resultWithRemote($environment, [$mount], self::SECONDS_LIMIT)->hasExitedWith(0);
    }

    /**
     * The branches of the remote, its default branch first, read over the same network as a clone, as the actor may read
     * it; none when it could not be read.
     *
     * @param  string  $remote
     * @param  string  $readerId
     * @return Option<list<string>>
     */
    public function branchesOf(string $remote, string $readerId): Option
    {
        $environment = $this->remotes->environmentForRemote($remote, $readerId)
            ->with('MODE', 'branches')
            ->with('REMOTE', $remote);

        $result = $this->resultWithRemote($environment, [], self::BRANCHES_SECONDS_LIMIT);

        $lines = preg_split('/\R/', $result->output, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return Option::when($result->hasExitedWith(0), $lines);
    }

    /**
     * How the script ended with a network and the journal within reach.
     *
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $mounts
     * @param  int  $secondsLimit
     * @return ContainerResult
     */
    private function resultWithRemote(
        EnvironmentVariableBag $environment,
        array $mounts,
        int $secondsLimit,
    ): ContainerResult {
        $start = ContainerStart::shortLived(self::IMAGE, $environment, $mounts)
            ->withHosts([self::JOURNAL_HOST => $this->journalAddress]);

        return $this->containers->run(new ShortLivedContainer($start, $secondsLimit)->builtFrom(self::DOCKERFILE));
    }

    /**
     * Whether the machine's history arrived in the volume: its commits fetched beside the journal's own branches, and the
     * current branch moved to them when nothing is lost; refused for a history that holds a private file.
     */
    public function fetchHistory(string $transferId, string $volume): bool
    {
        $privateFiles = implode("\n", $this->providers->privateFiles());

        $environment = new EnvironmentVariableBag()
            ->with('BUNDLE', self::STAGED_FOLDER.'/'.self::BUNDLE_FILE)
            ->with('PRIVATE_FILES', $privateFiles);

        return $this->hasWrittenInto($volume, 'history', $transferId, $environment);
    }

    /**
     * Whether files were packed for the machine; none when every chosen one was deleted.
     */
    public function hasPacked(string $transferId): bool
    {
        $archive = $this->archiveOf($transferId);

        return $this->files->exists($archive) && $this->files->size($archive) > 0;
    }

    /**
     * Where the packed files a machine gets wait, when there are any.
     */
    public function archiveOf(string $transferId): string
    {
        return $this->stagedFolderOf($transferId).'/'.self::ARCHIVE_FILE;
    }

    /**
     * The transfers something is kept for, by their ids, and the folders a cut-off fetch left behind.
     *
     * @return list<string>
     */
    public function stagedTransferIds(): array
    {
        if (! $this->files->isDirectory($this->transfersFolder)) {
            return [];
        }

        $folders = array_filter($this->files->directories($this->transfersFolder), $this->isNoRunningFetch(...));

        return array_values(array_map(basename(...), $folders));
    }

    /**
     * Whether the folder is of a transfer, or of a fetch that was cut off long ago.
     */
    private function isNoRunningFetch(string $folder): bool
    {
        if (! str_starts_with(basename($folder), CheckoutGitRunner::FETCH_PREFIX)) {
            return true;
        }

        return $this->files->lastModified($folder) < now()->subMinutes(self::FETCH_MINUTES)->getTimestamp();
    }

    /**
     * Deletes everything kept for the transfer.
     */
    public function discard(string $transferId): void
    {
        $this->files->deleteDirectory("{$this->transfersFolder}/{$transferId}");
    }

    /**
     * What a clone is made from; each part that is not given is left to the script.
     *
     * @param  Option<string>  $remote
     * @param  Option<string>  $commit
     * @param  Option<string>  $branch
     * @return EnvironmentVariableBag
     */
    private static function cloneEnvironmentOf(
        Option $remote = new None(),
        Option $commit = new None(),
        Option $branch = new None(),
    ): EnvironmentVariableBag {
        $environment = new EnvironmentVariableBag()->with('MODE', 'clone')->with('TARGET', self::TARGET_FOLDER);

        foreach ($remote as $address) {
            $environment = $environment->with('REMOTE', $address);
        }

        foreach ($commit as $sha) {
            $environment = $environment->with('COMMIT', $sha);
        }

        foreach ($branch as $name) {
            $environment = $environment->with('BRANCH', $name);
        }

        return $environment;
    }

    /**
     * Whether the container of the mode wrote into the volume, reading what was staged for its own transfer.
     *
     * @param  string  $volume
     * @param  string  $mode
     * @param  string  $transferId
     * @param  EnvironmentVariableBag  $environment
     * @return bool
     */
    private function hasWrittenInto(
        string $volume,
        string $mode,
        string $transferId,
        EnvironmentVariableBag $environment,
    ): bool {
        return $this->hasRun($mode, $environment->with('TARGET', self::TARGET_FOLDER), [
            Mount::writable($volume, self::TARGET_FOLDER),
            Mount::readOnly($this->stagedFolderOf($transferId), self::STAGED_FOLDER),
        ]);
    }

    /**
     * Whether the transfer's container ran in the mode with the environment, the mounts and no network, and exited
     * without a fault.
     *
     * @param  string  $mode
     * @param  EnvironmentVariableBag  $environment
     * @param  list<Mount>  $mounts
     * @return bool
     */
    private function hasRun(string $mode, EnvironmentVariableBag $environment, array $mounts): bool
    {
        $wholeEnvironment = $environment->with('MODE', $mode);
        $start = ContainerStart::shortLived(self::IMAGE, $wholeEnvironment, $mounts)->withoutNetwork();
        $container = new ShortLivedContainer($start, self::SECONDS_LIMIT)->builtFrom(self::DOCKERFILE);

        return $this->containers->run($container)->hasExitedWith(0);
    }

    /**
     * The transfer's own folder for what is uploaded or packed, made when it is not there yet, as the agents' Docker
     * refuses to mount a folder that does not exist.
     */
    private function stagedFolderOf(string $transferId): string
    {
        $folder = "{$this->transfersFolder}/{$transferId}";

        $this->files->ensureDirectoryExists($folder);

        return $folder;
    }
}
