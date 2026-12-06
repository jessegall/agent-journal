<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Requests\Settings\FactoryResetRequest;
use App\Http\Responses\PageActionResponder;
use App\Installation\Commands\FactoryReset\FactoryResetCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Asks for a factory reset once the owner typed the confirmation sentence; the updater carries it out on its next
 * round, and the journal comes back as a new installation.
 */
final readonly class FactoryResetController
{
    #[DispatchesCommand(FactoryResetCommand::class)]
    public function __invoke(
        FactoryResetRequest $request,
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $reset = new FactoryResetCommand($request->typedConfirmation());
        $commands->run($reset);

        return $responses->backWithNotice('The journal resets itself within a minute');
    }
}
