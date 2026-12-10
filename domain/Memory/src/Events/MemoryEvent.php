<?php

declare(strict_types=1);

namespace Domain\Memory\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a memory.
 */
interface MemoryEvent extends BusMessage {}
