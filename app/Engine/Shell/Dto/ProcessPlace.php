<?php

declare(strict_types=1);

namespace App\Engine\Shell\Dto;

use App\Engine\Data\JournalDto;

/**
 * Where a process goes that does not run beside its agent.
 */
final class ProcessPlace extends JournalDto
{
    /**
     * @param  string  $line  the line it waits in
     * @param  string  $machineId
     */
    public function __construct(public readonly string $line, public readonly string $machineId) {}
}
