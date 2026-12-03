<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RemoveAccount;

use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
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
