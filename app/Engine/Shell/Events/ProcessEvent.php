<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to a process.
 */
interface ProcessEvent extends BusMessage {}
