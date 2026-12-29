<?php

declare(strict_types=1);

namespace App\Engine\DomainSwitches\Events;

/**
 * A domain was switched on or off.
 */
final readonly class DomainSwitchUpdated implements DomainSwitchEvent
{
    public function __construct(public string $domainSwitchId, public bool $isOn) {}
}
