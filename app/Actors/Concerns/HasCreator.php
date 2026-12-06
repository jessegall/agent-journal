<?php

declare(strict_types=1);

namespace App\Actors\Concerns;

use App\Actors\ActorReference;
use App\Support\Eloquent\Accessor;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasCreator
{
    /** @return Attribute<ActorReference, never> */
    protected function creator(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->creator_type, $this->creator_id));
    }
}
