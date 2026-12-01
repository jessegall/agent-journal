<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Messages\Commands\SendMessage\SendMessageCommand;
use Domain\Chat\Data\MessageInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Sends the composer's message into the chat the window showed, as a reply when it names the message it answers; an
 * agent of the chat with a session runs on it.
 */
final readonly class SendMessageController
{
    #[Dispatches(SendMessageCommand::class)]
    public function __invoke(MessageInput $input, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new SendMessageCommand($input->inboxId, $input->body, $input->targetMessageNumber));

        return $redirect->back(303);
    }
}
