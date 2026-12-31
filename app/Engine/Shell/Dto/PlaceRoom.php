<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;

/**
 * How many processes of the journal a machine may run at once.
 */
final class PlaceRoom extends JournalDto
{
    /**
     * @param  string  $machineId
     * @param  int  $places  those that run there now included
     */
    public function __construct(public readonly string $machineId, public readonly int $places) {}
}
