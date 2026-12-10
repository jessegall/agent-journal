<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Agents\Models\Agent;
use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Actors\Contracts\CurrentActor;
use App\Deprecated\Bus\Attributes\DispatchesCommand;
use App\Deprecated\Bus\Contracts\CommandBus;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\StartPairInput;
use Domain\Chat\Support\ChatAgentCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Opens the chat of the viewer and an agent it may see, starting it with no first message when there is none yet.
 *
 * @deprecated
 */
final readonly class StartPairChatController
{
    #[DispatchesCommand(StartChatCommand::class)]
    public function __invoke(
        StartPairInput $input,
        ChatAgentCatalogue $agents,
        CurrentActor $actors,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $agent = $agents->visibleAgent($input->agentId);

        $members = [
            $actors->actor(),
            ActorReference::ofClass(Agent::class, $agent->agentId),
        ];

        $chat = $commands->run(new StartChatCommand($members))->get();

        return $redirect->route('chat.show', ['chat' => $chat->id], 303);
    }
}
