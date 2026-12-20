<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\SubmitAccountLoginCode;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Command;
use App\Engine\Drivers\Accounts\Models\AccountLogin;
use App\Engine\Drivers\Accounts\Resources\AccountLoginResource;

/**
 * Hands a waiting login the code the user pasted back.
 *
 * @extends Command<AccountLoginResource>
 */
#[InternalCommand]
final readonly class SubmitAccountLoginCodeCommand extends Command
{
    public function __construct(
        #[Target(AccountLogin::class)]
        public string $loginId,
        #[\SensitiveParameter]
        public string $code,
    ) {}
}
