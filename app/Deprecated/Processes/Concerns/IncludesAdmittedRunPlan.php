<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Concerns;

use App\Deprecated\Data\Attributes\Rules\ExternalId;
use App\Deprecated\Processes\Data\ExecutionPlan;
use App\Deprecated\Processes\Enums\RunMode;
use Spatie\LaravelData\Attributes\Computed;

/**
 * @deprecated
 */
trait IncludesAdmittedRunPlan
{
    #[Computed, ExternalId('the caller')]
    public string $admissionId {
        get => $this->admission->admissionId;
    }

    #[Computed]
    public RunMode $mode {
        get => $this->admission->mode;
    }

    #[Computed]
    public ExecutionPlan $plan {
        get => $this->admission->plan;
    }

    #[Computed]
    public string $sourceDigest {
        get => $this->admission->sourceDigest;
    }

    #[Computed]
    public string $registryRevision {
        get => $this->admission->registryRevision;
    }

    #[Computed]
    public string $policyRevision {
        get => $this->admission->policyRevision;
    }

    #[Computed]
    public string $workingFolder {
        get => $this->admission->workingFolder;
    }
}
