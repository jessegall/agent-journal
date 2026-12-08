<?php

declare(strict_types=1);

namespace App\Records;

use App\Bus\Contracts\CommandFactCollector;
use App\Records\Models\Link;
use App\Resolvers\Records\LinkBetweenResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Removes links one at a time, each raising its own fact, then runs the transaction listeners at once, so what rested
 * on the links ends before the caller reads on, outside a command too.
 */
final readonly class LinkRemoval
{
    public function __construct(private CommandFactCollector $facts) {}

    /**
     * Removes every link to or from the given models.
     *
     * @param  list<Model>  $models
     */
    public function forgetModels(array $models): void
    {
        if (! $this->hasModels($models)) {
            return;
        }

        $touching = TouchingRecordLinkResolver::forModels($models)->resolve();
        $this->runListenersAfter($this->removeAll($touching));
    }

    /**
     * Removes the link between the two models, in either direction.
     */
    public function removeBetween(Model $first, Model $second): void
    {
        $between = LinkBetweenResolver::of($first, $second)->resolve();
        $this->runListenersAfter($this->removeAll($between));
    }

    /**
     * @param  Collection<int, Link>  $links
     * @return list<string>
     */
    private function removeAll(Collection $links): array
    {
        $removedIds = $links->map(function (Link $link): string {
            $link->remove();

            return $link->id;
        });

        return array_values($removedIds->all());
    }

    /**
     * @param  list<string>  $ids
     */
    private function runListenersAfter(array $ids): void
    {
        if (! $this->hasLinkedRecordIds($ids)) {
            return;
        }

        $this->facts->runTransactionListeners();
    }

    /**
     * @param  array<array-key, mixed>  $models
     *
     * @phpstan-assert-if-true !array{} $models
     */
    private function hasModels(array $models): bool
    {
        return $models !== [];
    }

    /**
     * @param  array<array-key, mixed>  $ids
     *
     * @phpstan-assert-if-true !array{} $ids
     */
    private function hasLinkedRecordIds(array $ids): bool
    {
        return $ids !== [];
    }
}
