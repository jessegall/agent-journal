<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SetStartDefaults;

use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;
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
