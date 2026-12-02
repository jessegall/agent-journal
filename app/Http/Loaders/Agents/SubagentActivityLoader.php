<?php

declare(strict_types=1);

namespace App\Http\Loaders\Agents;

use App\Agents\Data\SubagentActivityData;
use App\Agents\Data\SubagentJobInput;
use App\Agents\Exceptions\SubagentReadRefused;
use App\Agents\SubagentReader;
use App\Exceptions\ModelMissing;
use App\Models\Agents\Agent;

/**
 * The tool calls a job's child made while the job ran; a root or child the viewer cannot see has none to read.
 */
final readonly class SubagentActivityLoader
{
    public function __construct(private SubagentReader $reader) {}

    /**
     * @throws SubagentReadRefused
     */
    public function __invoke(SubagentJobInput $input): SubagentActivityData
    {
        $root = Agent::findWithId($input->rootId)->getOrThrow(ModelMissing::for(Agent::class, $input->rootId));

        return $this->reader->activity($root, $input->jobId);
    }
}
