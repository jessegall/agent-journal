<?php

declare(strict_types=1);

namespace App\Deprecated\Processes;

use App\Deprecated\Support\Files\Contracts\FileService;
use App\Deprecated\Support\Files\Enums\RootFolder;
use App\Deprecated\Support\Files\Exceptions\RootFolderUnavailable;
use Illuminate\Container\Attributes\Config;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Whether the output disk has room for a new run's full capture; while it does not, admission starts nothing, and the
 * refusal lifts by itself once room returns.
 *
 * @deprecated
 */
final readonly class OutputDiskCapacity
{
    public function __construct(
        private FileService $files,
        #[Config('journal.processes.minimum_free_bytes')]
        private int $minimumFreeBytes,
    ) {}

    /**
     * Whether the disk of the process-output root folder has the room the settings ask for; a disk whose room cannot be
     * read does not stop a run.
     */
    public function hasCapacity(): bool
    {
        return $this->freeBytes()->map(fn (int $free) => $free >= $this->minimumFreeBytes)->getOrElse(true);
    }

    /**
     * Whether the disk shows the room the settings ask for: a command that can outlast its agent's wait starts only
     * on room the disk reports, never on room it cannot read.
     */
    public function hasKnownCapacity(): bool
    {
        return $this->freeBytes()->map(fn (int $free) => $free >= $this->minimumFreeBytes)->getOrElse(false);
    }

    /**
     * @return Option<int> the free bytes of the process-output root folder, or none when the disk cannot say
     */
    private function freeBytes(): Option
    {
        try {
            return Some::create($this->files->freeSpace(RootFolder::ProcessOutput));
        } catch (RootFolderUnavailable $unreadableOutputFolder) {
            return None::create();
        }
    }
}
