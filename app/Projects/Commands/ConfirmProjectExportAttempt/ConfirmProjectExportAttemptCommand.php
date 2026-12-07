<?php

declare(strict_types=1);

namespace App\Projects\Commands\ConfirmProjectExportAttempt;

use App\Projects\Data\ExportKey;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Projects\Policies\ConnectionsPolicy;
use App\Projects\ProjectCommand;

/**
 * The owner confirms the folder the script reported: it is asked for under an id its name gives, for the updater to
 * check and bind, and the request ends confirmed.
 *
 * @extends ProjectCommand<ExportKey>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class ConfirmProjectExportAttemptCommand extends ProjectCommand
{
    public function __construct(public string $attemptId) {}
}
