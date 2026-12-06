<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Chat\Commands\React\ReactCommand;
use Domain\Chat\Data\ReactInput;
use Illuminate\Http\RedirectResponse;

/**
 * Reacts to a message of the chat with one emoji, which is a reply to it.
 */
final readonly class ReactController
{
    #[DispatchesCommand(ReactCommand::class)]
    public function __invoke(ReactInput $input, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new ReactCommand($input->messageId, $input->emoji));

        return $responses->back();
    }
}
