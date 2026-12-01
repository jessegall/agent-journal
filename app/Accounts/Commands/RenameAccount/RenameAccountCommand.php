<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RenameAccount;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AccountPolicy;
use App\Support\Command;

/**
 * The owner gives an account a new name.
 *
 * @extends Command<null>
 */
#[Authorize(AccountPolicy::class, AccessType::Edit)]
final readonly class RenameAccountCommand extends Command
{
    public function __construct(public string $accountId, public string $label) {}
}
