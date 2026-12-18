<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event of an image that agents start on.
 */
interface ProgramImageEvent extends BusMessage {}
