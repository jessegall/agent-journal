<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Docker\Contracts\ShortLivedContainerRunner;
use App\Engine\Docker\Dto\Mount;
use App\Engine\Drivers\Accounts\Providers\AccountProviderRegistry;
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
    /**
     * The image.
     */
    private const string IMAGE = 'journal-file-transfer';

    /**
     * The dockerfile.
     */
    private const string DOCKERFILE = 'domain/Projects/resources/file-transfer/Dockerfile';

    /**
     * The target folder.
     */
    private const string TARGET_FOLDER = '/target';

    /**
     * The staged folder.
     */
    private const string STAGED_FOLDER = '/staged';

    /**
     * The seconds limit.
     */
    private const int SECONDS_LIMIT = 600;

    /**
     * The writable by agents.
     */
    private const int WRITABLE_BY_AGENTS = 0666;

    public function __construct(
        private ShortLivedContainerRunner $containers,
        private Filesystem $files,
        private AccountProviderRegistry $providers,
        #[Config('journal.uploads.root')]
        private string $uploadsFolder,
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
        $folder = $this->stagedFolder();
        $pathLines = implode("\n", $paths)."\n";

        $this->files->put("{$folder}/{$transferId}.paths", $pathLines);

        foreach ($archive as $uploaded) {
            $uploaded->move($folder, "{$transferId}.tar");
        }
    }

    /**
     * Keeps the git bundle of the machine's history where the agents' Docker reads it.
     */
    public function stageHistory(string $transferId, UploadedFile $bundle): void
    {
        $folder = $this->stagedFolder();

        $bundle->move($folder, "{$transferId}.bundle");
    }

    /**
     * Whether the transfer's files were written into the volume: each chosen path from the archive, or deleted when the
     * archive does not hold it.
     */
    public function apply(string $transferId, string $volume): bool
    {
        return $this->hasWorkedOnVolume('apply', $volume, [
            'ARCHIVE' => self::STAGED_FOLDER."/{$transferId}.tar",
            'PATHS' => self::STAGED_FOLDER."/{$transferId}.paths",
        ]);
    }

    /**
     * Whether the chosen files of the storage were packed for the machine to download.
     */
    public function pack(string $transferId, string $source): bool
    {
        $this->files->put($this->archiveOf($transferId), implode([]));

        $this->files->chmod($this->archiveOf($transferId), self::WRITABLE_BY_AGENTS);

        return $this->hasRun([
            'MODE' => 'pack',
            'SOURCE' => self::TARGET_FOLDER,
            'ARCHIVE' => self::STAGED_FOLDER."/{$transferId}.tar",
            'PATHS' => self::STAGED_FOLDER."/{$transferId}.paths",
        ], [
            Mount::readOnly($source, self::TARGET_FOLDER),
            Mount::writable($this->stagedFolder(), self::STAGED_FOLDER),
        ]);
    }

    /**
     * Whether the volume became a clone of the remote at the commit, or an empty repository when there is no remote.
     *
     * @param  string  $volume
     * @param  Option<string>  $remote
     * @param  Option<string>  $commit
     * @return bool
     */
    public function cloneInto(string $volume, Option $remote = new None(), Option $commit = new None()): bool
    {
        $settings = [];

        foreach ($remote as $address) {
            $settings['REMOTE'] = $address;
        }

        foreach ($commit as $sha) {
            $settings['COMMIT'] = $sha;
        }

        return $this->hasWorkedOnVolume('clone', $volume, $settings);
    }

    /**
     * Whether the machine's history arrived in the volume: its commits fetched beside the journal's own branches, and the
     * current branch moved to them when nothing is lost; refused for a history that holds a private file.
     */
    public function fetchHistory(string $transferId, string $volume): bool
    {
        return $this->hasWorkedOnVolume('history', $volume, [
            'BUNDLE' => self::STAGED_FOLDER."/{$transferId}.bundle",
            'PRIVATE_FILES' => implode("\n", $this->providers->privateFiles()),
        ]);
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
        return $this->stagedFolder()."/{$transferId}.tar";
    }

    /**
     * Whether the container of the mode wrote into the volume, reading the staged uploads beside it.
     *
     * @param  string  $mode
     * @param  string  $volume
     * @param  array<string, string>  $settings
     * @return bool
     */
    private function hasWorkedOnVolume(string $mode, string $volume, array $settings): bool
    {
        return $this->hasRun([
            'MODE' => $mode,
            'TARGET' => self::TARGET_FOLDER,
            ...$settings,
        ], [
            Mount::writable($volume, self::TARGET_FOLDER),
            Mount::readOnly($this->stagedFolder(), self::STAGED_FOLDER),
        ]);
    }

    /**
     * Whether the transfer's container ran with the settings and the mounts and exited without a fault.
     *
     * @param  array<string, string>  $environment
     * @param  list<Mount>  $mounts
     * @return bool
     */
    private function hasRun(array $environment, array $mounts): bool
    {
        return $this->containers->result(
            self::IMAGE,
            self::DOCKERFILE,
            $environment,
            $mounts,
            self::SECONDS_LIMIT,
        )->hasExitedWith(0);
    }

    /**
     * Where the machine's upload of a transfer is kept until it is written, made when it is not there yet, as the
     * agents' Docker refuses to mount a folder that does not exist.
     */
    private function stagedFolder(): string
    {
        $folder = "{$this->uploadsFolder}/transfers";

        $this->files->ensureDirectoryExists($folder);

        return $folder;
    }
}
