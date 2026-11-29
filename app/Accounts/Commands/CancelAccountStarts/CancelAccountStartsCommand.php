<?php

declare(strict_types=1);

namespace App\Accounts\Commands\CancelAccountStarts;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentCleanupPolicy;
use App\Support\Command;
use App\Support\RecordIdentity;

/**
 * Cancels the starts of a held account that have no process yet, and answers how many it cancelled; every live
 * process of its other starts is stopped, so they end with it.
 *
 * @extends Command<int>
 */
#[Authorize(AgentCleanupPolicy::class, AccessType::Edit)]
final readonly class CancelAccountStartsCommand extends Command
{
    public function __construct(public RecordIdentity $account) {}
}
