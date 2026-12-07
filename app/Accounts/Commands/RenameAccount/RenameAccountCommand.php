<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RenameAccount;

use App\Accounts\AccountCommand;
use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
use App\Bus\Attributes\HandledBy;

/**
 * The owner gives an account a new name.
 *
 * @extends AccountCommand<null>
 */
#[HandledBy(RenameAccountHandler::class)]
#[Authorize(AccountPolicy::class, AccessType::Edit)]
final readonly class RenameAccountCommand extends AccountCommand
{
    public function __construct(public string $accountId, public string $label) {}
}
