<?php

declare(strict_types=1);

namespace App\Accounts\Eloquent;

use App\Accounts\Models\Account;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use Closure;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limits the account records to an actor granted the account read, which only the owner holds: an agent, the system
 * or a request with nobody acting sees none. It asks on every query, so a worker that serves many requests never
 * keeps an earlier request's actor.
 *
 * @implements Scope<Model>
 */
final readonly class AccountOwnerScope implements Scope
{
    /**
     * @param  Closure(): CurrentActor  $actors
     * @param  Closure(): Gate  $gate
     */
    public function __construct(private Closure $actors, private Closure $gate) {}

    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! $this->canRead()) {
            $builder->whereKey([]);
        }
    }

    private function canRead(): bool
    {
        $actors = ($this->actors)();

        if (! $actors->hasActor()) {
            return false;
        }

        $gate = ($this->gate)();

        return $gate->allows(AccessType::View->ability(), Account::class);
    }
}
