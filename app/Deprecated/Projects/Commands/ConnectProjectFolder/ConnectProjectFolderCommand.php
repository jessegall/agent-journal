<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\ConnectProjectFolder;

use App\Deprecated\Projects\ProjectCommand;

/**
 * The owner connects a folder the installation exports as a project under a label, or retries one whose preparation
 * failed; the folder is prepared once the change commits.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class ConnectProjectFolderCommand extends ProjectCommand
{
    public function __construct(
        public string $exportId,
        public string $label,
    ) {}

    /**
     * The export the folder is connected from.
     */
    public function export(): string
    {
        return $this->exportId;
    }
}
