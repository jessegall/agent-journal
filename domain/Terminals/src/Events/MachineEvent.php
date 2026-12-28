<?php

declare(strict_types=1);

namespace Domain\Terminals\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a machine of a user.
 */
interface MachineEvent extends BusMessage {}
