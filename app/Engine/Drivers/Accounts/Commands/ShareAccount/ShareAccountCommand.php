<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\ShareAccount;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Lets a user run agents on an account or no longer; without a user it is about everyone.
 *
 * @extends Command<AccountResource>
 */
#[InternalCommand]
final readonly class ShareAccountCommand extends Command
{
    /**
     * @param  string  $accountId
     * @param  bool  $isAllowed
     * @param  Option<string>  $userId
     */
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public bool $isAllowed,
        public Option $userId = new None(),
    ) {}
}
