<?php

declare(strict_types=1);

namespace App\Engine\Shell\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent classified a segment shape the journal could not classify.
 */
final readonly class ShellClassificationCreated implements BusMessage
{
    public function __construct(public string $actorId, public string $shape) {}
}
