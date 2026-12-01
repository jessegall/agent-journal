<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RemoveAccount;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AccountPolicy;
use App\Support\Command;

/**
 * The owner removes an account and its login.
 *
 * @extends Command<null>
 */
#[Authorize(AccountPolicy::class, AccessType::Delete)]
final readonly class RemoveAccountCommand extends Command
{
    public function __construct(public string $accountId) {}
}
