<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An actor replaced the actions kept for a shape the journal had learned already.
 */
final readonly class ShellClassificationUpdated implements BusMessage
{
    public function __construct(public string $actorId, public string $shape) {}
}
