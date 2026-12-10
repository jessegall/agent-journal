<?php

declare(strict_types=1);

namespace App\Deprecated\Projects\Commands\RequestManagedProjectExport;

use App\Deprecated\Projects\Data\ExportKey;
use App\Deprecated\Projects\ProjectCommand;

/**
 * An empty project folder the journal manages itself is asked for under a free id made from the name, which it gives
 * back; the updater makes it under the installation and binds it into the agent daemon on its next round. Only
 * importing a repository runs it.
 *
 * @extends ProjectCommand<ExportKey>
 *
 * @deprecated
 */
final readonly class RequestManagedProjectExportCommand extends ProjectCommand
{
    public function __construct(public string $name) {}
}
