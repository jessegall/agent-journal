<?php

declare(strict_types=1);

namespace App\Accounts\Commands\PauseAccountStarts;

use App\Accounts\PausedAccountStarts;
use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AgentCleanupPolicy;
use App\Support\Command;
use App\Support\RecordIdentity;

/**
 * Holds an account's starts for its maintenance, after its owner stopped new starts on it: it answers every start
 * still running on the account, each of which must end before the account's sign-in changes.
 *
 * @extends Command<PausedAccountStarts>
 */
#[Authorize(AgentCleanupPolicy::class, AccessType::Edit)]
final readonly class PauseAccountStartsCommand extends Command
{
    public function __construct(public RecordIdentity $account) {}
}
