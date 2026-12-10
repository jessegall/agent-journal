<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Chat\Data\ReadShownInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * @deprecated
 */
final readonly class ReadShownController
{
    /**
     * Records that the viewer read each message the page showed it, as one action.
     */
    #[DispatchesCommand(ReadShownMessagesCommand::class)]
    public function __invoke(ReadShownInput $input, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new ReadShownMessagesCommand($input->inboxId, $input->messageIds));

        $home = $redirect->getUrlGenerator()->route('home', absolute: false);

        // The page that showed the messages, Home or Chat's own, is shown again.
        return $redirect->back(303, [], $home);
    }
}
