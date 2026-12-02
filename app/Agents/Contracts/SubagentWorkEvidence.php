<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Agents\Data\SubagentEvidenceData;
use App\Models\Agents\SubagentJob;

/**
 * What a domain shows of the work a delegated job left, such as the tasks its child made; each domain that has some
 * tags its own implementation, and a viewer sees only what its own reads allow.
 */
interface SubagentWorkEvidence
{
    /**
     * The container tag every domain's evidence of a job is found under.
     */
    public const string TAG = 'subagent-work-evidence';

    /**
     * @return list<SubagentEvidenceData>
     */
    public function evidenceOf(SubagentJob $job): array;
}
