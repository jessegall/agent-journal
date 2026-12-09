<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Models\Support\JournalBuilder;
use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Records\Concerns\PendingFactDeliveryResolverIdeSupport;
use App\Resolvers\Records\Scopes\PendingFactDeliveryResolverScopes;
use App\Support\IdList;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;

/**
 * The PendingFactDelivery records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingFactDelivery>
 */
class PendingFactDeliveryResolver extends ModelResolver
{
    use PendingFactDeliveryResolverIdeSupport;
    use PendingFactDeliveryResolverScopes;

    /**
     * The delivery of the occurrence's fact to the subscriber, when it was written before.
     *
     * @return ScopedRecordSelection<PendingFactDelivery>
     */
    public static function ofOccurrence(string $subscriber, string $factType, string $occurrenceId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofOccurrence($subscriber, $factType, $occurrenceId));
    }

    /**
     * The due deliveries, oldest due first.
     *
     * @return PendingFactDeliveryResolver<list<PendingFactDelivery>>
     */
    public static function due(int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readDue($query, $limit));
    }

    /**
     * The due deliveries of these ids, oldest due first.
     *
     * @param  string|list<string>  ...$ids
     * @return PendingFactDeliveryResolver<list<PendingFactDelivery>>
     */
    public static function dueAmong(int $limit, array|string ...$ids): self
    {
        $flatIds = IdList::flatten($ids);

        return self::reading(static fn (JournalBuilder $query) => self::readDue($query->whereKey($flatIds), $limit));
    }

    /**
     * @param  JournalBuilder<PendingFactDelivery>  $query
     * @return list<PendingFactDelivery>
     */
    private static function readDue(JournalBuilder $query, int $limit): array
    {
        $due = $query->due(CarbonImmutable::now())->oldestDueFirst()->limit($limit);

        return array_values($due->get()->all());
    }
}
