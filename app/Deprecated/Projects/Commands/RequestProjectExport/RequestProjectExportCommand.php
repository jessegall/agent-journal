<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\RequestProjectExport;

use App\Deprecated\Projects\ProjectCommand;

/**
 * The owner asks for a folder of the machine under a name; the updater binds it into the agent daemon on its next
 * round, after which it can be connected as a project.
 *
 * @extends ProjectCommand<null>
 *
 * @deprecated
 */
final readonly class RequestProjectExportCommand extends ProjectCommand
{
    public function __construct(
        public string $exportId,
        public string $hostPath,
    ) {}
}
