<?php

declare(strict_types=1);

namespace App\Engine\Bus;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * @template TReturn = mixed
 *
 * One action, with its actor, its targets and its Data written out as properties.
 */
abstract readonly class Command implements BusMessage {}
