<?php

declare(strict_types=1);

namespace Domain\Scripts\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a script.
 */
interface ScriptEvent extends BusMessage {}
