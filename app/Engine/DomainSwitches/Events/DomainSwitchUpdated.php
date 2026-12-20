<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * A domain was switched on or off.
 */
final readonly class DomainSwitchUpdated implements BusMessage
{
    public function __construct(public string $domainSwitchId, public bool $isOn) {}
}
