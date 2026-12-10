<?php

declare(strict_types=1);

namespace App\Processes\Models\Concerns;

use App\Actors\ActorReference;
use App\Models\Support\Accessor;
use App\Processes\Dtos\ReaderRequest;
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
