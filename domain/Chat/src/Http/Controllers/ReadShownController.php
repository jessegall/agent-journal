<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Bus\Contracts\RequestKey;
use App\Messages\Commands\ReadMessage\ReadMessageCommand;
use Domain\Chat\Data\ReadShownInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

final readonly class ReadShownController
{
    /**
     * Records that the viewer read each message the page showed it, each read under a key of its own made from the
     * request's, so two messages read at once never share one.
     */
    #[Dispatches(ReadMessageCommand::class)]
    public function __invoke(
        ReadShownInput $input,
        CommandBus $commands,
        RequestKey $keys,
        Redirector $redirect,
    ): RedirectResponse {
        foreach ($input->messageIds as $messageId) {
            $keys->forPart("read-{$messageId}", fn () => $commands->run(new ReadMessageCommand($messageId)));
        }

        $home = $redirect->getUrlGenerator()->route('home', absolute: false);

        // The page that showed the messages, Home or Chat's own, is shown again.
        return $redirect->back(303, [], $home);
    }
}
