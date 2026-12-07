<?php

declare(strict_types=1);

namespace App\Projects\Commands\RequestProjectExport;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\ProjectCommand;

/**
 * The owner asks for a folder of the machine under a name; the updater binds it into the agent daemon on its next
 * round, after which it can be connected as a project.
 *
 * @extends ProjectCommand<null>
 */
#[HandledBy(RequestProjectExportHandler::class)]
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class RequestProjectExportCommand extends ProjectCommand
{
    public function __construct(
        public string $exportId,
        public string $hostPath,
    ) {}
}
