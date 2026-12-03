<?php

declare(strict_types=1);

namespace App\Projects\Commands\CancelProjectExportAttempt;

use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Command;
use App\Projects\Policies\ConnectionsPolicy;

/**
 * The owner gives up a request to add a folder by its script: its code and any reported path are forgotten; a request
 * already confirmed stays confirmed.
 *
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class CancelProjectExportAttemptCommand extends Command
{
    public function __construct(public string $attemptId) {}
}
