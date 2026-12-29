<?php

declare(strict_types=1);

namespace Tests\Fixtures\ExtensionUses\Cargo\Ships;

use Tests\Fixtures\ExtensionUses\Cargo\Ports\Contracts\Berth;
use Tests\Fixtures\ExtensionUses\Cargo\Ports\Support\TideReader;

final class ShipMooring
{
    public function __construct(public readonly Berth $berth, public readonly TideReader $tides) {}
}
