<?php

declare(strict_types=1);

namespace App\Projects\Commands\RequestManagedProjectExport;

use App\Bus\Attributes\HandledBy;
use App\Projects\Data\ExportKey;
use App\Projects\ProjectCommand;

/**
 * An empty project folder the journal manages itself is asked for under a free id made from the name, which it gives
 * back; the updater makes it under the installation and binds it into the agent daemon on its next round. Only
 * importing a repository runs it.
 *
 * @extends ProjectCommand<ExportKey>
 */
#[HandledBy(RequestManagedProjectExportHandler::class)]
final readonly class RequestManagedProjectExportCommand extends ProjectCommand
{
    public function __construct(public string $name) {}
}
