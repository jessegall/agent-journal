<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Contracts\RecordScope;
use App\Deprecated\Support\Resolver\Contracts\RefusingScope;
use Closure;
use Exception;
use Illuminate\Database\Eloquent\Model;
use App\Deprecated\Support\Resolver\ScopedRecordSelection;

/**
 * A scope with the refusal one() throws when it picks out no record, such as GatewayUnavailable for a gateway that is
 * gone; locked() keeps the refusal.
 *
 * @template M of Model
 *
 * @implements RefusingScope<M>
 *
 * @deprecated
 */
final readonly class RefusingRecordScope implements RefusingScope
{
    /**
     * @param  Closure | RecordScope<*>  $scope
     */
    public function __construct(private Closure|RecordScope $scope, private Exception $missing) {}

    public function accepts(Model $model): bool
    {
        return ! $this->scope instanceof RecordScope || $this->scope->accepts($model);
    }

    /**
     * @param  JournalBuilder<M>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        ScopedRecordSelection::apply($query, $this->scope);
    }

    public function missing(): Exception
    {
        return $this->missing;
    }
}
