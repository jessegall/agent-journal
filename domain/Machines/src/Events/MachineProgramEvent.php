<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to the program the journal gives to machines.
 */
interface MachineProgramEvent extends BusMessage {}
