<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Records\Generated\PendingFactDeliveryResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;

/**
 * The PendingFactDelivery records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PendingFactDeliveryResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<PendingFactDelivery>
 */
class PendingFactDeliveryResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use PendingFactDeliveryResolverMakers<T>
     */
    use PendingFactDeliveryResolverMakers;

    /**
     * The due deliveries, of these ids when given, oldest due first and locked, skipping those another worker holds.
     *
     * @param  list<string>|null  $ids
     * @return PendingFactDeliveryResolver<list<PendingFactDelivery>>
     */
    public static function lockedDue(array|null $ids, int $limit): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedDue($query, $ids, $limit));
    }

    /**
     * @param  JournalBuilder<PendingFactDelivery>  $query
     * @param  list<string>|null  $ids
     * @return list<PendingFactDelivery>
     */
    private static function readLockedDue(JournalBuilder $query, array|null $ids, int $limit): array
    {
        $query = $query->due(CarbonImmutable::now())->oldestDueFirst()->limit($limit)->lock('for update skip locked');

        if ($ids !== null) {
            $query->whereKey($ids);
        }

        return array_values($query->get()->all());
    }
}
