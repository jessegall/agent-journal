<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Scopes;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Scopes\ClosureScope;

/**
 * The narrowings of PendingFactDeliveryResolver: its model's relations, its time and the scopes it marks, written by php tools/refactor resolver-scopes.
 *
 * @code-commandments-generated
 */
trait PendingFactDeliveryResolverScopes
{
    /**
     * @return $this
     *
     * @phpstan-return static
     */
    public function dueBatch(int $limit): static
    {
        return $this->within(new ClosureScope(static fn (JournalBuilder $query, int $limit) => $query->scopes(['dueBatch' => [$limit]]), $limit));
    }
}
