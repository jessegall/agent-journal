<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that changed the list of numbered processes: one was added, moved up, started, changed or ended.
 */
interface ProcessLineEvent extends BusMessage {}
