<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver;

use App\Deprecated\Models\Support\JournalBuilder;
use App\Deprecated\Support\Resolver\Contracts\RefusingScope;
use App\Deprecated\Support\Resolver\Enums\ReadLock;
use Exception;
use Illuminate\Database\Eloquent\Model;

/**
 * A refusing scope read under a lock: it locks the query, then applies the scope, and keeps the scope's refusal.
 *
 * @template M of Model
 *
 * @implements RefusingScope<M>
 *
 * @deprecated
 */
final readonly class LockedRefusingScope implements RefusingScope
{
    /**
     * @param  RefusingScope<M>  $scope
     */
    public function __construct(private RefusingScope $scope, private ReadLock $mode = ReadLock::Update) {}

    public function accepts(Model $model): bool
    {
        return $this->scope->accepts($model);
    }

    /**
     * @param  JournalBuilder<M>  $query
     */
    public function apply(JournalBuilder $query): void
    {
        $this->scope->apply($query->locked($this->mode));
    }

    public function missing(): Exception
    {
        return $this->scope->missing();
    }
}
