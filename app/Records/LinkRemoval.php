<?php

declare(strict_types=1);

namespace App\Records;

use App\Bus\Contracts\CommandFactCollector;
use App\Records\Concerns\RemovesLinks;
use Illuminate\Database\Eloquent\Model;

/**
 * Removes links outside a handler, for the middleware that unlinks a deleted record, then runs the transaction
 * listeners at once, so what rested on the links ends before the caller reads on.
 */
final readonly class LinkRemoval
{
    use RemovesLinks;

    public function __construct(private CommandFactCollector $facts) {}

    /**
     * Removes every link to or from the given models.
     *
     * @param  list<Model>  $models
     */
    public function forgetModels(array $models): void
    {
        $removedIds = $this->removeLinksOf($models);

        if ($this->hasRemovedLinks($removedIds)) {
            $this->facts->runTransactionListeners();
        }
    }

    /**
     * @param  array<array-key, mixed>  $ids
     *
     * @phpstan-assert-if-true !array{} $ids
     */
    private function hasRemovedLinks(array $ids): bool
    {
        return $ids !== [];
    }
}
