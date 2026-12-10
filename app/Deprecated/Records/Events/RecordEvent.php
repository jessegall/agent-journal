<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Events;

use App\Deprecated\States\Contracts\Events\Event;

/**
 * Something happened to a record, its numbers or its settings.
 *
 * @deprecated
 */
interface RecordEvent extends Event {}
