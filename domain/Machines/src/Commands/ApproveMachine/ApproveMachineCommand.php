<?php

declare(strict_types=1);

namespace Domain\Machines\Commands\ApproveMachine;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\PageCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Machines\Commands\MachineCommand;
use Domain\Machines\Data\ApproveMachineData;
use Domain\Machines\Models\MachineOffer;
use Domain\Machines\Resources\MachineResource;

/**
 * The owner's yes to the request a line shows, which makes the machine known.
 *
 * @extends MachineCommand<MachineResource>
 */
#[Atomic]
#[PageCommand]
#[Policy(MachineOffer::class, Authorize::Update)]
final readonly class ApproveMachineCommand extends MachineCommand
{
    public function __construct(
        #[Target(MachineOffer::class)]
        public string $offerId,
        public ApproveMachineData $data,
    ) {}
}
