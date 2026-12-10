<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Dtos\Support;

use App\Deprecated\Processes\Data\ExecutionPlan;
use App\Deprecated\Processes\Enums\RunMode;

/**
 * @deprecated
 */
final readonly class AdmittedRunPlan
{
    public function __construct(
        public string $admissionId,
        public RunMode $mode,
        public ExecutionPlan $plan,
        public string $sourceDigest,
        public string $registryRevision,
        public string $policyRevision,
        public string $workingFolder,
    ) {}
}
