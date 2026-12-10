<?php

declare(strict_types=1);

namespace App\Accounts\Commands\RenameAccount;

use App\Accounts\AccountCommand;
use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;

/**
 * The owner gives an account a new name.
 *
 * @extends AccountCommand<null>
 */
#[Authorize(AccountPolicy::class, AccessType::Update)]
final readonly class RenameAccountCommand extends AccountCommand
{
    public function __construct(public string $accountId, public string $label) {}
}
