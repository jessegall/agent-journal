<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RemoveAccount;

use App\Accounts\AccountCommand;

/**
 * The owner removes an account and its login.
 *
 * @extends AccountCommand<null>
 *
 * @deprecated
 */
final readonly class RemoveAccountCommand extends AccountCommand
{
    public function __construct(public string $accountId) {}
}
