<?php

declare(strict_types=1);

namespace App\Engine\Updates\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to an update of the journal.
 */
interface UpdateEvent extends BusMessage {}
