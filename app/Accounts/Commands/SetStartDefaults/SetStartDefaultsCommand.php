<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SetStartDefaults;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AccountPolicy;
use App\Support\Command;

/**
 * The owner sets the model and effort agents of an account start with, and whether it is its driver's default account.
 *
 * @extends Command<null>
 */
#[Authorize(AccountPolicy::class, AccessType::Edit)]
final readonly class SetStartDefaultsCommand extends Command
{
    public function __construct(
        public string $accountId,
        public string|null $model,
        public string|null $effort,
        public bool $isDefault,
    ) {}
}
