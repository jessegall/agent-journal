<?php

declare(strict_types=1);

namespace Domain\Terminals\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What names the machine of a terminal.
 */
final class TerminalMachineData extends JournalData
{
    /**
     * @param  string  $machineMark
     * @param  Option<string>  $machineName  none when the terminal gave no name
     * @param  Option<string>  $machineStart
     */
    public function __construct(
        public readonly string $machineMark,
        public readonly Option $machineName = new None(),
        public readonly Option $machineStart = new None(),
    ) {}
}
