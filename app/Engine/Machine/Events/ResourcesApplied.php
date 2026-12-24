<?php

declare(strict_types=1);

namespace App\Engine\Machine\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A user applied how the machine is divided, whether a value changed or follows from the machine again.
 */
final readonly class ResourcesApplied implements BusMessage {}
