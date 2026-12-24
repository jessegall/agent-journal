<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something changed in how other journals reach this one through a tunnel.
 */
interface JournalTunnelEvent extends BusMessage
{
    /**
     * The id of the tunnel the event is about.
     */
    public string $tunnelId { get; }
}
