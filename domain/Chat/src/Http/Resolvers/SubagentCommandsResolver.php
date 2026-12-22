<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\ChatTerminalLineData;
use Domain\Chat\Http\Requests\ChatSubagentRequest;
use Domain\Chat\Support\SubagentActivityReader;
use Domain\Core\Agents\Contracts\AgentsApi;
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
        $calls = $this->agents->subagentActivityOf($this->request->record()->id)->toolCalls;

        return array_reverse($this->activities->commandsOf($calls));
    }
}
