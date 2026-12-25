<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Sessions\Dto\DriverRunToolCall;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Data\TerminalOutputData;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Support\SubagentActivityReader;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\SubagentToolCalls;
use Override;

/**
 * Reads the commands the subagent open in the panel beside a chat ran, the newest last.
 *
 * @implements PageResolver<list<ChatTerminalLineData>>
 */
final readonly class SubagentCommandsResolver implements PageResolver
{
    public function __construct(
        private ChatSubagentRequest $request,
        private AgentsApi $agents,
        private SubagentToolCalls $toolCalls,
        private SubagentActivityReader $activities,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return list<ChatTerminalLineData>
     */
    #[Override]
    public function resolve(): array
    {
        return array_reverse($this->activities->commandsOf($this->calls()));
    }

    /**
     * What the lines the viewer opened printed.
     *
     * @return list<TerminalOutputData>
     */
    public function outputs(): array
    {
        return $this->activities->outputsOf($this->calls(), $this->request->terminalOutputKeys());
    }

    /**
     * What the subagent did with its tools, the newest first.
     *
     * @return list<DriverRunToolCall>
     */
    private function calls(): array
    {
        $filters = AgentFilters::all()->only($this->request->record()->id);

        return $this->agents->findMany($filters, $this->toolCalls)->sole();
    }
}
