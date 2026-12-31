<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\FinishAccountLogin;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Enums\AccountLoginFailure;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Ends a login whose driver exited: it connects the account its folder now holds, or fails with the reason.
 *
 * @extends Command<AccountLoginResource>
 */
#[InternalCommand]
final readonly class FinishAccountLoginCommand extends Command
{
    /**
     * @param  string  $loginId
     * @param  bool  $isLoginHeld
     * @param  Option<string>  $failure
     * @param  Option<string>  $accountName
     * @param  Option<AccountLoginFailure>  $failureType
     */
    public function __construct(
        #[Target(AccountLogin::class)]
        public string $loginId,
        public bool $isLoginHeld,
        public Option $failure = new None(),
        public Option $accountName = new None(),
        public Option $failureType = new None(),
    ) {}
}
