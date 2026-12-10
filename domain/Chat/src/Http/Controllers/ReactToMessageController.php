<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponder;
use Domain\Chat\Commands\ReactToMessage\ReactToMessageCommand;
use Domain\Chat\Data\ReactToMessageInput;
use Illuminate\Http\RedirectResponse;

/**
 * Reacts to a message of the chat with one emoji, which is a reply to it.
 *
 * @deprecated
 */
final readonly class ReactToMessageController
{
    #[DispatchesCommand(ReactToMessageCommand::class)]
    public function __invoke(ReactToMessageInput $input, CommandBus $commands, PageActionResponder $responses): RedirectResponse
    {
        $commands->run(new ReactToMessageCommand($input->inboxId, $input->messageId, $input->emoji));

        return $responses->back();
    }
}
