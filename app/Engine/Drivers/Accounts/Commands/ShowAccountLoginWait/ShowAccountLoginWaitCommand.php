<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\ShowAccountLoginWait;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Data\LoginWaitData;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;

/**
 * Shows what a starting login waits for.
 *
 * @extends Command<AccountLoginResource>
 */
#[InternalCommand]
final readonly class ShowAccountLoginWaitCommand extends Command
{
    public function __construct(
        #[Target(AccountLogin::class)]
        public string $loginId,
        public LoginWaitData $wait,
    ) {}
}
