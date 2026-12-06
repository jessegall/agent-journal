<?php

declare(strict_types=1);

namespace App\Support\Resolver;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Which records of a model a resolver reads: it applies its filters and order to the model's query. A model names the
 * scopes it accepts with ScopedBy.
 *
 * @template M of Model
 */
interface RecordScope
{
    /**
     * @param  Builder<M>  $query
     */
    public function apply(Builder $query): void;
}
