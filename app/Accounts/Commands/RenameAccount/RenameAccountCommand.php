<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RenameAccount;

use App\Accounts\AccountCommand;

/**
 * The owner gives an account a new name.
 *
 * @extends AccountCommand<null>
 *
 * @deprecated
 */
final readonly class RenameAccountCommand extends AccountCommand
{
    public function __construct(public string $accountId, public string $label) {}
}
