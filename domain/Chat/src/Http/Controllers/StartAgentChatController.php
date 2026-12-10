<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\StartAgentChat\StartAgentChatCommand;
use Domain\Chat\Http\Requests\Agents\StartAgentRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Starts an agent and opens a chat between the owner and it as one action, then goes to that chat; the owner's first message there
 * is what the agent's first run answers.
 *
 * @deprecated
 */
final readonly class StartAgentChatController
{
    #[DispatchesCommand(StartAgentChatCommand::class)]
    public function __invoke(StartAgentRequest $request, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $chat = $commands->run(new StartAgentChatCommand($request->toData()))->get();

        return $redirect->route('chat.show', ['chat' => $chat->id], 303);
    }
}
