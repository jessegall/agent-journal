<?php

declare(strict_types=1);

namespace Domain\Integrations\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something happened to the icon of a host.
 */
interface ServiceIconEvent extends BusMessage {}
