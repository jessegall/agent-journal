<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers\Membership;

use App\Actors\Contracts\CurrentActor;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use App\Models\Agents\Agent;
use App\Sessions\Contracts\AgentDirectory;
use App\Support\ActorReference;
use Domain\Chat\Commands\StartChat\StartChatCommand;
use Domain\Chat\Data\StartPairInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Starts the chat of the viewer and an agent it may see, with no first message, where the chat page shows none yet.
 */
final readonly class StartPairChatController
{
    #[Dispatches(StartChatCommand::class)]
    public function __invoke(
        StartPairInput $input,
        AgentDirectory $agents,
        CurrentActor $actors,
        CommandBus $commands,
        Redirector $redirect,
    ): RedirectResponse {
        $agent = $agents->visibleAgent($input->agentId);

        $members = [
            $actors->actor(),
            ActorReference::ofClass(Agent::class, $agent->agentId),
        ];

        $commands->run(new StartChatCommand($members));

        return $redirect->back(303);
    }
}
