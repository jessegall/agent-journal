<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Commands\StartAccountLogin;

use App\Engine\Bus\Command;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use App\Engine\Drivers\Accounts\Data\StartAccountLoginData;

/**
 * Starts a provider login: its program runs in a container, and its challenge shows once it printed it.
 */
final readonly class StartAccountLoginCommand extends Command implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public StartAccountLoginData $data,
    ) {}
}
