<?php

declare(strict_types=1);

namespace App\Support\Resolver\Contracts;

use App\Support\Eloquent\JournalBuilder;
use Illuminate\Database\Eloquent\Model;

/**
 * Which records of a model a resolver reads, as a class: it filters the model's query with the model's own scopes and
 * order, and says which models it accepts. #[Resolver(scope: ...)] makes it from the container and a subject resolver's
 * withScope() takes it; both refuse it for a model it does not accept.
 *
 * @template M of Model
 */
interface RecordScope
{
    /**
     * Whether this scope reads records of the model, such as every model that can be assigned; asked before apply().
     */
    public function accepts(Model $model): bool;

    /**
     * @param  JournalBuilder<M>  $query
     */
    public function apply(JournalBuilder $query): void;
}
