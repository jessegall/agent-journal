<?php

declare(strict_types=1);

namespace App\Actors\Concerns;

use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;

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
