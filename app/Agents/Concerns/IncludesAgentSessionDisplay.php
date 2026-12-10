<?php

declare(strict_types=1);

namespace App\Agents\Concerns;

use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * @deprecated
 */
trait IncludesAgentSessionDisplay
{
    #[Computed, Ulid]
    public string|null $sessionId {
        get => $this->sessionDetails->sessionId;
    }

    #[Computed]
    public string|null $sessionDriverLabel {
        get => $this->sessionDetails->sessionDriverLabel;
    }

    #[Computed]
    public string|null $sessionModel {
        get => $this->sessionDetails->sessionModel;
    }

    #[Computed]
    public string|null $sessionEffort {
        get => $this->sessionDetails->sessionEffort;
    }
}
