<?php

declare(strict_types=1);

namespace Domain\Tasks\Data\Concerns;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * @deprecated
 */
trait IncludesTaskActivity
{
    #[Computed, Ulid]
    public string $id {
        get => $this->activity->id;
    }

    #[Computed]
    public string $actorType {
        get => $this->activity->actor->type;
    }

    #[Computed, Ulid]
    public string $actorId {
        get => $this->activity->actor->id;
    }

    #[Computed]
    public int $sequence {
        get => $this->activity->sequence;
    }

    #[Computed]
    public CarbonImmutable $at {
        get => $this->activity->at;
    }
}
