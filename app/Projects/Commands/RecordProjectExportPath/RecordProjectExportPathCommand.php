<?php

declare(strict_types=1);

namespace App\Projects\Commands\RecordProjectExportPath;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Command;
use App\Bus\Enums\CommandEntry;

/**
 * A folder's script reports the folder's real path with its one-time code, run as the journal for exactly this: the
 * waiting request of that code keeps the path for its owner to confirm, and the code is spent.
 *
 * @extends Command<null>
 */
#[CommandEntryAttribute(CommandEntry::FolderReport)]
final readonly class RecordProjectExportPathCommand extends Command
{
    public function __construct(
        public string $codeDigest,
        public string $path,
        public string|null $hostMachineName,
        public string|null $folderKeyDigest,
    ) {}
}
