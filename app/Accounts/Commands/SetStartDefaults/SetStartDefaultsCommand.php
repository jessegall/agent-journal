<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SetStartDefaults;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AccountPolicy;
use App\Support\Command;

/**
 * The owner sets what new agents start with on one account: whether it is the account new agents start on, and the
 * model and effort they run there; none keeps the driver's own.
 *
 * @extends Command<null>
 */
#[Authorize(AccountPolicy::class, AccessType::Edit)]
final readonly class SetStartDefaultsCommand extends Command
{
    public function __construct(
        public string $accountId,
        public bool $isDefault,
        public string|null $model,
        public string|null $effort,
    ) {}
}
