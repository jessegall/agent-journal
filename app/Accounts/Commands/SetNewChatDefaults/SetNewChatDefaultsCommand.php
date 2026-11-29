<?php

declare(strict_types=1);

namespace App\Accounts\Commands\SetNewChatDefaults;

use App\Agents\Enums\AccessType;
use App\Attributes\Commands\Authorize;
use App\Policies\AccountPolicy;
use App\Support\Command;

/**
 * The owner sets what new chats start with on one account: whether it is the account new chats start on, and the
 * model and effort they run there; none keeps the driver's own.
 *
 * @extends Command<null>
 */
#[Authorize(AccountPolicy::class, AccessType::Edit)]
final readonly class SetNewChatDefaultsCommand extends Command
{
    public function __construct(
        public string $accountId,
        public bool $isDefault,
        public string|null $model,
        public string|null $effort,
    ) {}
}
