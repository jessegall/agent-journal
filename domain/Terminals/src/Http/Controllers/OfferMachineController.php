<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Terminals\Commands\OfferMachine\OfferMachineCommand;
use Domain\Terminals\Http\Requests\OfferMachineRequest;
use Domain\Terminals\Models\Machine;
use Domain\Terminals\Support\MachineAddress;
use Illuminate\Http\RedirectResponse;

/**
 * Gives the user a connection line to paste on their other machine.
 */
#[Policy(Machine::class, Authorize::Create)]
final readonly class OfferMachineController
{
    public const string FLASH = 'machineLine';

    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responses,
        private MachineAddress $address,
    ) {}

    /**
     * Delivers the new line once, in the action response.
     */
    public function __invoke(OfferMachineRequest $request): RedirectResponse
    {
        $site = $this->address->site();
        $line = $this->commands->dispatch(new OfferMachineCommand());
        $path = route('machines.line', ['code' => $line->code], absolute: false);
        $command = $site->command($path, $line->code);

        return $this->responses->backWithValue(self::FLASH, $command);
    }
}
