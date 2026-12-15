<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Something that happened to the switch of a domain.
 */
interface DomainSwitchEvent extends BusMessage
{
    /**
     * The domain switch that changed.
     */
    public string $domainSwitchId { get; }
}
