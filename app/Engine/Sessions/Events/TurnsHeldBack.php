<?php

declare(strict_types=1);

namespace App\Engine\Sessions\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Raised when more turns than before stand in line without a free place, or without the memory for one more agent, and
 * every few seconds while some do.
 */
final readonly class TurnsHeldBack implements BusMessage
{
    public function __construct(public int $count) {}
}
