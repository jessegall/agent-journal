<?php

declare(strict_types=1);

namespace Domain\Documents\Models\Concerns;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

/**
 * For a Documents model that stores a Markdown body: the body's stored length in bytes, computed by the database, so
 * a body too large to show is refused before it is ever loaded.
 *
 * @deprecated
 */
trait MeasuresBody
{
    /**
     * Selects the body's stored length in bytes as body_bytes.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function withBodyBytes(Builder $query): void
    {
        $query->selectByteLength('body', 'body_bytes');
    }
}
