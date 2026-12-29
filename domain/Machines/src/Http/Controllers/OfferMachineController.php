<?php

declare(strict_types=1);

namespace Domain\Machines\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Machines\Commands\OfferMachine\OfferMachineCommand;
use Domain\Machines\Http\Requests\OfferMachineRequest;
use Domain\Machines\Models\Machine;
use Illuminate\Http\RedirectResponse;

/**
 * Gives the user a connection line to paste on their other machine.
 */
#[Policy(Machine::class, Authorize::Create)]
final readonly class OfferMachineController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responses) {}

    /**
     * Makes a new line and goes back to the page, which shows it until it is used or expires.
     */
    public function __invoke(OfferMachineRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new OfferMachineCommand($request->machineId()));

        return $this->responses->back();
    }
}
