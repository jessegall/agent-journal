<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Sessions\Contracts\AgentDirectory;
use App\Support\ActorReference;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\StartPairInput;
use Domain\Chat\Support\ChatDirectory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Opens the chat of the viewer and an agent it may see, starting it with no first message when there is none yet.
 */
final readonly class StartPairChatController
{
    #[Dispatches(StartChatCommand::class)]
    public function __invoke(
        StartPairInput $input,
        AgentDirectory $agents,
        CurrentActor $actors,
        CommandBus $commands,
        ChatDirectory $chats,
        Redirector $redirect,
    ): RedirectResponse {
        $agent = $agents->visibleAgent($input->agentId);

        $members = [
            $actors->actor(),
            ActorReference::ofClass(Agent::class, $agent->agentId),
        ];

        $inboxId = $chats->existingOf($members)->id ?? $commands->run(new StartChatCommand($members));

        return $redirect->route('chat.conversation', ['conversation' => $inboxId], 303);
    }
}
