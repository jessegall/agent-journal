<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Controllers;

use App\Agents\Commands\SetAgentDispatch\SetAgentDispatchCommand;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\CommandBus;
use App\Http\Responses\PageActionResponses;
use Domain\Chat\Data\AgentDispatchInput;
use Illuminate\Http\RedirectResponse;

/**
 * Sets one of an agent's dispatch rights from its menu and goes back to the chat, which reads the committed value.
 */
final readonly class SetAgentDispatchController
{
    #[DispatchesCommand(SetAgentDispatchCommand::class)]
    public function __invoke(AgentDispatchInput $input, CommandBus $commands, PageActionResponses $responses): RedirectResponse
    {
        $commands->run(new SetAgentDispatchCommand($input->agentId, $input->setting, $input->isEnabled));

        return $responses->back();
    }
}
