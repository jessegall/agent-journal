<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Domains\ActorIds;
use App\Engine\Shell\Models\Process;
use App\Http\Data\ProcessListData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\ProcessListReader;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Override;

/**
 * Reads the processes agents started for the chat: its own agents, and the subagents below them.
 *
 * @implements PageResolver<ProcessListData>
 */
final readonly class ChatProcessesDataResolver implements PageResolver
{
    public function __construct(
        private ChatRequest $request,
        private AgentsApi $agents,
        private ProcessListReader $lists,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): ProcessListData
    {
        $subject = $this->request->runSubject();
        $subagentIds = $this->agents->findMany(AgentFilters::startedUnder($subject), new ActorIds());
        $processes = Process::query()->inRunsForOrOfActors($subject, $subagentIds);

        return $this->lists->listOf($processes, $this->addressOf(...));
    }

    /**
     * The address of the process in the panel beside the chat.
     */
    private function addressOf(string $processId): string
    {
        return route('chats.processes.show', [
            'inbox' => $this->request->recordId(),
            'record' => $processId,
        ]);
    }
}
