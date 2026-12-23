<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The product mark an item of a panel leads with, in a ring in the colour of the item's status.
 */
#[TypeScript]
final class PanelItemMarkData extends JournalData
{
    /**
     * @param  DriverMarkData  $driver
     * @param  bool  $isDashed  whether the ring is broken, as for work that did not begin yet or broke off
     */
    public function __construct(
        public readonly DriverMarkData $driver,
        public readonly bool $isDashed,
    ) {}
}
