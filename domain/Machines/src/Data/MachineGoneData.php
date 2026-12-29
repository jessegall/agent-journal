<?php

declare(strict_types=1);

namespace Domain\Machines\Data;

use App\Engine\Data\JournalData;

/**
 * Since when a machine is without its connection.
 */
final class MachineGoneData extends JournalData
{
    /**
     * @param  int  $at
     */
    public function __construct(public readonly int $at) {}
}
