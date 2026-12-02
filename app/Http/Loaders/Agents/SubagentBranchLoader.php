<?php

declare(strict_types=1);

namespace App\Http\Loaders\Agents;

use App\Actors\Contracts\CurrentActor;
use App\Agents\Data\SubagentBranchData;
use App\Agents\Data\SubagentBranchInput;
use App\Agents\Exceptions\SubagentReadRefused;
use App\Agents\SubagentReader;
use App\Exceptions\ModelMissing;
use App\Models\Agents\Agent;

/**
 * A page of the children one parent delegated to in a root's tree; a root the viewer cannot see has no tree to read.
 */
final readonly class SubagentBranchLoader
{
    public function __construct(private SubagentReader $reader, private CurrentActor $actors) {}

    /**
     * @throws SubagentReadRefused
     */
    public function __invoke(SubagentBranchInput $input): SubagentBranchData
    {
        $root = Agent::findWithId($input->rootId)->getOrThrow(ModelMissing::for(Agent::class, $input->rootId));

        return $this->reader->branch($this->actors->actor(), $root, $input->parentId, $input->cursor);
    }
}
