<?php

declare(strict_types=1);

namespace Tests\Engine\Bus\Fixtures;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An event no domain gives the facts of.
 */
final readonly class UnreadEvent implements BusMessage {}
