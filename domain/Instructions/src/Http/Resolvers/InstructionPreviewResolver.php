<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Resolvers;

use App\Http\Data\InstructionPreviewData;
use App\Http\Instructions\Contracts\InstructionPreviewReader;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Override;

/**
 * The preview of the agent the reload names, or of the first agent, with every agent to choose from.
 *
 * @implements PageResolver<InstructionPreviewData>
 */
final readonly class InstructionPreviewResolver implements PageResolver
{
    /**
     * The most agents to choose from.
     */
    private const int AGENT_LIMIT = 100;

    public function __construct(private AgentsApi $agents, private InstructionPreviewReader $previews) {}

    /**
     * What the chosen agent reads, among the newest agents.
     */
    #[Override]
    public function resolve(): InstructionPreviewData
    {
        $agents = $this->agents->paginate(self::AGENT_LIMIT, AgentFilters::all());

        /**
         * @var list<string> $actorIds
         */
        $actorIds = $agents->pluck('actorId')->all();
        $withoutAgent = InstructionPreviewData::withoutAgent();

        return $this->previews->previewAmong($actorIds)->getOrElse($withoutAgent);
    }
}
