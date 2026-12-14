<?php

declare(strict_types=1);

namespace Domain\Instructions\Http\Resolvers;

use App\Http\Data\InstructionPreviewData;
use App\Http\Instructions\InstructionPreviewReader;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Core\Agents\AgentsApi;
use Override;

/**
 * The preview of the agent the reload names, or of the first agent, with every agent to choose from.
 *
 * @implements PageResolver<InstructionPreviewData>
 */
final readonly class InstructionPreviewResolver implements PageResolver
{
    public function __construct(private AgentsApi $agents, private InstructionPreviewReader $previews) {}

    /**
     * What the chosen agent reads.
     */
    #[Override]
    public function resolve(): InstructionPreviewData
    {
        $withoutAgent = InstructionPreviewData::withoutAgent();

        return $this->previews->previewAmong($this->agents->actorIds())->getOrElse($withoutAgent);
    }
}
