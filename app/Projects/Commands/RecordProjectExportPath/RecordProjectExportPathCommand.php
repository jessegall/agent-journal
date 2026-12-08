<?php

declare(strict_types=1);

namespace App\Projects\Commands\RecordProjectExportPath;

use App\Bus\Attributes\CommandEntryAttribute;
use App\Bus\Attributes\HandledBy;
use App\Bus\Enums\CommandEntry;
use App\Projects\ProjectCommand;

/**
 * A folder's script reports the folder's real path with its one-time code, run as the journal for exactly this: the
 * waiting request of that code keeps the path for its owner to confirm, and the code is spent.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(RecordProjectExportPathHandler::class)]
#[CommandEntryAttribute(CommandEntry::FolderReport, 'folder report')]
final readonly class RecordProjectExportPathCommand extends ProjectCommand
{
    public function __construct(
        public string $codeDigest,
        public string $path,
        public string|null $hostMachineName = null,
        public string|null $folderKeyDigest = null,
    ) {}
}
