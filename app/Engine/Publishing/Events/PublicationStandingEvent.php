<?php

declare(strict_types=1);

namespace App\Engine\Publishing\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent fell behind what it would get from a publish, or caught up with it.
 */
interface PublicationStandingEvent extends BusMessage {}
