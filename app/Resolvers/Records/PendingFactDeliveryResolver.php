<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Contracts\TargetResolver;
use App\Resolvers\Records\Generated\PendingFactDeliveryResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Carbon\CarbonImmutable;

/**
 * The PendingFactDelivery records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PendingFactDeliveryResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements TargetResolver<PendingFactDelivery>
 *
 * @method PendingFactDeliveryResolver oneById(string $id)
 * @method PendingFactDeliveryResolver optionalById(string $id)
 * @method PendingFactDeliveryResolver manyById(string ...$ids)
 * @method PendingFactDeliveryResolver pageById(RecordPage $page, string ...$ids)
 * @method PendingFactDeliveryResolver due(list|null $ids, int $limit)
 */
class PendingFactDeliveryResolver extends ModelResolver implements TargetResolver
{
    /**
     * @use PendingFactDeliveryResolverMakers<T>
     */
    use PendingFactDeliveryResolverMakers;

    /**
     * The due deliveries, of these ids when given, oldest due first.
     *
     * @param  list<string>|null  $ids
     * @return PendingFactDeliveryResolver<list<PendingFactDelivery>>
     */
    protected static function scopeDue(array|null $ids, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readDue($query, $ids, $limit));
    }

    /**
     * @param  JournalBuilder<PendingFactDelivery>  $query
     * @param  list<string>|null  $ids
     * @return list<PendingFactDelivery>
     */
    private static function readDue(JournalBuilder $query, array|null $ids, int $limit): array
    {
        $query = $query->due(CarbonImmutable::now())->oldestDueFirst()->limit($limit);

        if ($ids !== null) {
            $query->whereKey($ids);
        }

        return array_values($query->get()->all());
    }
}
