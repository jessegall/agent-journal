<?php

declare(strict_types=1);

namespace App\Accounts\Commands\AddAccount;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AccountPolicy;
use App\Support\Command;
use SensitiveParameter;

/**
 * The owner adds an account of a driver, named, with the login pasted for it; the answer is the new account's id.
 *
 * @extends Command<string>
 */
#[Authorize(AccountPolicy::class, AccessType::Create)]
final readonly class AddAccountCommand extends Command
{
    public function __construct(
        public string $driver,
        public string $label,
        #[SensitiveParameter]
        public string $login,
    ) {}
}
