<?php

declare(strict_types=1);

namespace Tests\Fixtures\ExtensionRequirements\Cargo\Ships;

use Tests\Fixtures\ExtensionRequirements\Cargo\Ports\Contracts\Berth;

final class ShipMooring
{
    public function __construct(public readonly Berth $berth) {}
}
