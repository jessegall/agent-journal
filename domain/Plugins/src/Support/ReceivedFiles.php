<?php

declare(strict_types=1);

namespace Domain\Plugins\Support;

use App\Engine\Files\JournalFilesystem;
use Illuminate\Container\Attributes\Config;

/**
 * Keeps the archive a computer sent for a check run until the run has read it, where the agents' Docker can mount it.
 */
final readonly class ReceivedFiles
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

        $isWithinLimit = $this->files->writeStream($unfinished, $body, self::BYTES_LIMIT + 1)
            ->filter(static fn (int $bytes): bool => $bytes <= self::BYTES_LIMIT)
            ->isDefined();

        if (! $isWithinLimit) {
            $this->forget($runId);

            return false;
        }

        return $this->files->move($unfinished, "{$folder}/".self::ARCHIVE);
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
}
