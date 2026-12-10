<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models\Concerns;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Processes\Dtos\ReaderRequest;
use Illuminate\Database\Eloquent\Casts\Attribute;

/**
 * @deprecated
 */
trait HasReaderRequest
{
    /** @return Attribute<ReaderRequest, never> */
    protected function readerRequest(): Attribute
    {
        return Accessor::get(fn () => new ReaderRequest($this->project_id, $this->shell_request_id));
    }

    /** @return Attribute<ActorReference, never> */
    protected function actor(): Attribute
    {
        return Accessor::get(fn () => ActorReference::fromStored($this->actor_type, $this->actor_id));
    }
}
