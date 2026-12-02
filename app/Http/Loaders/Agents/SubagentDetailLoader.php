<?php

declare(strict_types=1);

namespace App\Http\Loaders\Agents;

use App\Agents\Data\SubagentDetailData;
use App\Agents\Data\SubagentJobInput;
use App\Agents\Exceptions\SubagentReadRefused;
use App\Agents\Models\Agent;
use App\Agents\SubagentReader;
use App\Projects\Exceptions\ModelMissing;

/**
 * One job of a root's tree opened: its messages, brief first, and its times; a root the viewer cannot see has none.
 */
final readonly class SubagentDetailLoader
{
    public function __construct(private SubagentReader $reader) {}

    /**
     * @throws SubagentReadRefused
     */
    public function __invoke(SubagentJobInput $input): SubagentDetailData
    {
        $root = Agent::findWithId($input->rootId)->getOrThrow(ModelMissing::for(Agent::class, $input->rootId));

        return $this->reader->detail($root, $input->jobId);
    }
}
