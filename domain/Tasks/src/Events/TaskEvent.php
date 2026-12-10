<?php

declare(strict_types=1);

namespace Domain\Tasks\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to a task or its log.
 */
interface TaskEvent extends BusMessage {}
