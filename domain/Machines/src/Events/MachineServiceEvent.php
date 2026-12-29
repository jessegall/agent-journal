<?php

declare(strict_types=1);

namespace Domain\Machines\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * The connection service went silent or was heard again.
 */
interface MachineServiceEvent extends BusMessage {}
