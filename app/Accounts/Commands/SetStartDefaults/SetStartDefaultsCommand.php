<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SetStartDefaults;

use App\Accounts\AccountCommand;
use App\Accounts\Policies\AccountPolicy;
use App\Agents\Enums\AccessType;
use App\Bus\Attributes\Authorize;

/**
 * The owner sets the model and effort agents of an account start with, and whether it is its driver's default account.
 *
 * @extends AccountCommand<null>
 */
#[Authorize(AccountPolicy::class, AccessType::Update)]
final readonly class SetStartDefaultsCommand extends AccountCommand
{
    public function __construct(
        public string $accountId,
        public string|null $model,
        public string|null $effort,
        public bool $isDefault,
    ) {}
}
