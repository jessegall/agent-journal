<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\EnrollMachine;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Options\Option;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Data\EnrollMachineData;
use Domain\Machines\Enums\EnrollOutcome;
use Domain\Machines\Models\MachineOffer;

/**
 * Keeps the one request of a machine on its line, which gives the machine nothing until the yes.
 *
 * @extends MachineCommand<EnrollOutcome>
 */
#[InternalCommand]
final readonly class EnrollMachineCommand extends MachineCommand
{
    /**
     * @param  Option<string>  $offerId
     * @param  EnrollMachineData  $data
     */
    public function __construct(
        #[Target(MachineOffer::class)]
        public Option $offerId,
        public EnrollMachineData $data,
    ) {}
}
