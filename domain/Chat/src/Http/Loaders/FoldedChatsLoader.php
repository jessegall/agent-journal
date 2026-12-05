<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Loaders;

use Domain\Chat\Data\AgentPageData;
use Domain\Chat\Data\FoldedChatsInput;
use Domain\Chat\Http\Support\AgentList;

final readonly class FoldedChatsLoader
{
    public function __construct(private AgentList $listing) {}

    public function __invoke(FoldedChatsInput $input): AgentPageData
    {
        return $this->listing->folded($input->agentIds);
    }
}
