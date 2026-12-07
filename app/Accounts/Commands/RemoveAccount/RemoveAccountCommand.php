<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RemoveAccount;

use App\Accounts\AccountCommand;
use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/**
 * The owner removes an account and its login.
 *
 * @extends AccountCommand<null>
 */
#[HandledBy(RemoveAccountHandler::class)]
#[Authorize(AccountPolicy::class, AccessType::Delete)]
final readonly class RemoveAccountCommand extends AccountCommand
{
    public function __construct(public string $accountId) {}
}
