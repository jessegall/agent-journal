<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\CancelAccountLogin;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;

/**
 * Ends a sign-in the user left, such as by going back in the Add an account dialog or closing it.
 *
 * @extends Command<AccountLoginResource>
 */
final readonly class CancelAccountLoginCommand extends Command
{
    public function __construct(
        #[Target(AccountLogin::class)]
        public string $loginId,
    ) {}
}
