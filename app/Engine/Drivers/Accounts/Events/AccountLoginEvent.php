<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event of a provider login, naming the login and the actor it is for.
 */
interface AccountLoginEvent extends BusMessage
{
    public string $loginId { get; }

    public string $actorId { get; }
}
