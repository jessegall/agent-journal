<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Agents\Commands\SetAgentDispatch\SetAgentDispatchCommand;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\CommandBus;
use Domain\Chat\Data\AgentDispatchInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Sets one of an agent's dispatch rights from its menu and goes back to the chat, which reads the committed value.
 */
final readonly class SetAgentDispatchController
{
    #[Dispatches(SetAgentDispatchCommand::class)]
    public function __invoke(AgentDispatchInput $input, CommandBus $commands, Redirector $redirect): RedirectResponse
    {
        $commands->run(new SetAgentDispatchCommand($input->agentId, $input->setting, $input->isEnabled));

        return $redirect->back(303);
    }
}
