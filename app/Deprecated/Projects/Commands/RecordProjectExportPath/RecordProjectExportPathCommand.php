<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\RecordProjectExportPath;

use App\Deprecated\Projects\ProjectCommand;

/**
 * A folder's script reports the folder's real path with its one-time code, run as the journal for exactly this: the
 * waiting request of that code keeps the path for its owner to confirm, and the code is spent.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class RecordProjectExportPathCommand extends ProjectCommand
{
    public function __construct(
        public string $codeDigest,
        public string $path,
        public string|null $hostMachineName = null,
        public string|null $folderKeyDigest = null,
    ) {}
}
