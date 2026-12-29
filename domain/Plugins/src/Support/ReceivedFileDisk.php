<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Files\JournalFilesystem;
use App\Engine\Http\ExecutionLimit;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Config;
use Illuminate\Container\Attributes\Scoped;

/**
 * Keeps the archive a machine sent for a check run until the run has read it, where the agents' Docker can mount it.
 */
#[Scoped]
final readonly class ReceivedFileDisk
{
    /**
     * The name of an archive in the folder of its run.
     */
    public const string ARCHIVE = 'sent.tar.gz';

    /**
     * The most bytes one archive may have.
     */
    public const int BYTES_LIMIT = 67108864;

    /**
     * How long sending one archive may take, in seconds; the script on the machine stops by then too.
     */
    private const int SECONDS_LIMIT = 240;

    /**
     * The name of an archive that is still being written.
     */
    private const string UNFINISHED = 'unfinished';

    public function __construct(
        private JournalFilesystem $files,
        #[Config('plugins.received_folder')]
        private string $root,
    ) {}

    /**
     * Whether the archive of the run arrived whole.
     */
    public function has(string $runId): bool
    {
        return $this->files->exists($this->folderOf($runId).'/'.self::ARCHIVE);
    }

    /**
     * Writes what the stream holds as the archive of the run, a piece at a time; whether it did. One over the limit
     * leaves nothing.
     *
     * @param  string  $runId
     * @param  resource  $body
     * @return bool
     */
    public function keep(string $runId, mixed $body): bool
    {
        $folder = $this->folderOf($runId);
        $unfinished = "{$folder}/".self::UNFINISHED;

        $this->files->ensureDirectoryExists($folder);

        if (! $this->isWrittenWithinLimit($unfinished, $body)) {
            $this->forget($runId);

            return false;
        }

        return $this->files->move($unfinished, "{$folder}/".self::ARCHIVE);
    }

    /**
     * The ids of the runs the disk holds an archive of.
     *
     * @return list<string>
     */
    public function runIds(): array
    {
        if (! $this->files->isDirectory($this->root)) {
            return [];
        }

        $folders = $this->files->directories($this->root);

        return array_values(array_map(basename(...), $folders));
    }

    /**
     * Removes the archive of the run.
     */
    public function forget(string $runId): void
    {
        $this->files->deleteDirectory($this->folderOf($runId));
    }

    /**
     * The folder that holds the archive of the run and nothing else.
     */
    public function folderOf(string $runId): string
    {
        return "{$this->root}/{$runId}";
    }

    /**
     * Whether the whole stream went into the file within the limit of bytes. A machine may send slower than a page is
     * made, so the request gets more time for it, and the worker its own limit back.
     *
     * @param  string  $path
     * @param  resource  $body
     * @return bool
     */
    private function isWrittenWithinLimit(string $path, mixed $body): bool
    {
        $written = ExecutionLimit::during(
            self::SECONDS_LIMIT,
            fn (): Option => $this->files->writeStream($path, $body, self::BYTES_LIMIT + 1),
        );

        return $written->filter(static fn (int $bytes): bool => $bytes <= self::BYTES_LIMIT)->isDefined();
    }
}
