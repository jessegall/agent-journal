<?php

declare(strict_types=1);

namespace App\Deprecated\Actors\Concerns;

use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * @deprecated
 */
trait IncludesCreator
{
    #[Computed]
    public string $creatorType {
        get => $this->creator->type;
    }

    #[Computed, Ulid]
    public string $creatorId {
        get => $this->creator->id;
    }
}
