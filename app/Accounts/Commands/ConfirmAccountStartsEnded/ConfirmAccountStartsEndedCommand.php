<?php

declare(strict_types=1);

namespace App\Accounts\Commands\ConfirmAccountStartsEnded;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentCleanupPolicy;
use App\Support\Command;
use App\Support\RecordIdentity;

/**
 * Confirms that every start of a held account has ended, so its owner may change the account's sign-in; it is
 * refused while one still runs.
 *
 * @extends Command<null>
 */
#[Authorize(AgentCleanupPolicy::class, AccessType::Edit)]
final readonly class ConfirmAccountStartsEndedCommand extends Command
{
    public function __construct(public RecordIdentity $account) {}
}
