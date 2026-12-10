<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Http\Responses\PageActionResponder;
use App\Deprecated\Installation\Commands\FactoryReset\FactoryResetCommand;
use Illuminate\Http\RedirectResponse;

/**
 * Requests a factory reset for the updater.
 *
 * @deprecated
 */
final readonly class FactoryResetController
{
    #[DispatchesCommand(FactoryResetCommand::class)]
    public function __invoke(
        CommandBus $commands,
        PageActionResponder $responses,
    ): RedirectResponse {
        $commands->run(new FactoryResetCommand());

        return $responses->backWithNotice('The journal resets itself within a minute');
    }
}
