<?php

declare(strict_types=1);

namespace Domain\Terminals\Http\Controllers;

use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Terminals\Http\Requests\RecordBusyTurnRequest;
use Domain\Terminals\Models\TerminalChat;
use Illuminate\Http\Response;

/**
 * Takes the report of a launcher whose turn goes on with another model, as its provider does not answer.
 */
final readonly class RecordBusyTurnController
{
    public function __construct(private AgentsApi $agents) {}

    /**
     * Has the agent of the run say with which model its turn goes on.
     */
    public function __invoke(RecordBusyTurnRequest $request): Response
    {
        $chat = TerminalChat::query()->forRun($request->run()->id)->firstOrFail();
        $agent = $this->agents->findFirst(AgentFilters::forActors($chat->agent_actor_id))->get();

        $this->agents->moveBusyTurn($agent->id, $chat->inbox_id, $request->busyModel(), $request->nextModel());

        return new Response(status: Response::HTTP_NO_CONTENT);
    }
}
