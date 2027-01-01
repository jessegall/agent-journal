<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Contracts;

use App\Engine\Drivers\Data\DriverMarkData;

/**
 * Gives the driver's mark of those among some writers that are agents.
 */
interface WriterMarkSource
{
    /**
     * The marks by actor id; an actor that runs no driver has none.
     *
     * @param  list<string>  $actorIds
     * @return array<string, DriverMarkData>
     */
    public function marksOf(array $actorIds): array;
}
