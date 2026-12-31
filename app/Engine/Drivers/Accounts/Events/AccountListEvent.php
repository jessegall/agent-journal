<?php

declare(strict_types=1);

namespace App\Engine\Drivers\Accounts\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event that changes which accounts there are to choose from, or what one is called; using an account is none.
 */
interface AccountListEvent extends BusMessage {}
