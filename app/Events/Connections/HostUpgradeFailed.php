<?php

declare(strict_types=1);

namespace App\Events\Connections;

use App\Hosts\Contracts\HostUpgradeEvent;

/**
 * The host could not upgrade and stays on its release: the failed instruction and the release it was to bring.
 */
final readonly class HostUpgradeFailed implements HostUpgradeEvent
{
    public function __construct(
        public string $hostId,
        public string $instructionId,
        public string $release,
    ) {}
}
