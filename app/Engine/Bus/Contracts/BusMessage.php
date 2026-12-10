<?php

declare(strict_types=1);

namespace App\Engine\Bus\Contracts;

/**
 * Anything that may travel on the bus: a command, an event or a job. A handler yields one, and the bus sends it after
 * the command's transaction commits.
 */
interface BusMessage {}
