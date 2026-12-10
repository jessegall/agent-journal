<?php

declare(strict_types=1);

namespace App\Records\Concerns;

use App\Projects\Dtos\ProjectOwner;
use App\Support\Assign\AssignmentHolder;
use PhpOption\Option;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * @deprecated
 */
trait IncludesWorkCard
{
    #[Computed, Ulid]
    public string $id {
        get => $this->work->id;
    }

    #[Computed]
    public int $number {
        get => $this->work->number;
    }

    #[Computed]
    public string $title {
        get => $this->work->title;
    }

    #[Computed]
    public ProjectOwner $owner {
        get => $this->work->owner;
    }

    /** @var Option<AssignmentHolder> */
    #[Computed]
    public Option $holder {
        get => $this->work->holder;
    }
}
