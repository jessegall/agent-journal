<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Contracts\Events\Event;

/**
 * A step of an agent's first message: its failure kept, its one retry taken or sent.
 */
interface FirstMessageEvent extends Event
{
    public string $agentId { get; }
}
