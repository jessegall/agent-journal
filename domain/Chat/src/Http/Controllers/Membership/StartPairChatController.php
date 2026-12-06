<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Models\Agent;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Inboxes\Models\Inbox;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\StartPairInput;
use Domain\Chat\Support\ChatAgentReader;
use Domain\Chat\Support\ChatCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Opens the chat of the viewer and an agent it may see, starting it with no first message when there is none yet.
 */
final readonly class StartPairChatController
{
    #[DispatchesCommand(StartChatCommand::class)]
    public function __invoke(
        StartPairInput $input,
        ChatAgentReader $agents,
        CurrentActor $actors,
        CommandBus $commands,
        ChatCatalogue $chats,
        Redirector $redirect,
    ): RedirectResponse {
        $agent = $agents->visibleAgent($input->agentId);

        $members = [
            $actors->actor(),
            ActorReference::ofClass(Agent::class, $agent->agentId),
        ];

        $existing = $chats->existingOf($members)->map(static fn (Inbox $chat) => $chat->id);
        $inboxId = $existing->getOrCall(static fn () => $commands->run(new StartChatCommand($members))->get()->id);

        return $redirect->route('chat.show', ['chat' => $inboxId], 303);
    }
}
