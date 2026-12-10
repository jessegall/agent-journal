<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Concerns;

use Spatie\LaravelData\Attributes\Computed;

/**
 * @deprecated
 */
trait IncludesRecordDescription
{
    #[Computed]
    public string $title {
        get => $this->description->title;
    }

    #[Computed]
    public string $brief {
        get => $this->description->brief;
    }

    #[Computed]
    public int $revision {
        get => $this->description->revision;
    }
}
