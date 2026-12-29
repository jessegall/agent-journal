<?php

declare(strict_types=1);

namespace Domain\Machines\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\Option;
use Domain\Machines\Contracts\MachineContract;

/**
 * The machine after its report, and where its user opens the Machines page.
 */
final class MachineReport extends JournalDto
{
    /**
     * @param  MachineContract  $machine
     * @param  Option<string>  $settings  none when only the journal's own machine can open it
     */
    public function __construct(public readonly MachineContract $machine, public readonly Option $settings) {}
}
