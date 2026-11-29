<?php

declare(strict_types=1);

namespace App\Projects\Commands\RetryProjectImport;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\ConnectionsPolicy;
use App\Support\Command;

/**
 * The owner tries a failed import again, under a new attempt, so the earlier attempt's completion is ignored.
 *
 * @extends Command<null>
 */
#[Authorize(ConnectionsPolicy::class, AccessType::Create)]
final readonly class RetryProjectImportCommand extends Command
{
    public function __construct(public string $importId) {}
}
