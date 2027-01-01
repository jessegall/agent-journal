<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\RecordRefusedSignIn;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Models\Account;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * Records that the provider refused the sign-in of an account.
 *
 * @extends Command<AccountResource>
 */
#[InternalCommand]
final readonly class RecordRefusedSignInCommand extends Command
{
    /**
     * @param  string  $accountId
     * @param  Option<string>  $signInDigest  that of the saved login the refused copy was made of; none when not known
     */
    public function __construct(
        #[Target(Account::class)]
        public string $accountId,
        public Option $signInDigest = new None(),
    ) {}
}
