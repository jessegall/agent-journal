<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Concerns;

use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * @deprecated
 */
trait IncludesApprover
{
    #[Computed]
    public string $approverType {
        get => $this->approver->type;
    }

    #[Computed, Ulid]
    public string $approverId {
        get => $this->approver->id;
    }
}
