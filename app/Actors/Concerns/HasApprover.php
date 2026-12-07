<?php

declare(strict_types=1);

namespace App\Actors\Concerns;

use App\Actors\ActorReference;
use App\Models\Support\Accessor;
use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasApprover
{
    /** @return Attribute<ActorReference, never> */
    protected function approver(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->approver_type, $this->approver_id));
    }
}
