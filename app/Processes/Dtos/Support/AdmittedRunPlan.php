<?php

declare(strict_types=1);

namespace App\Processes\Dtos\Support;

use App\Processes\Data\ExecutionPlan;
use App\Processes\Enums\RunMode;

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
