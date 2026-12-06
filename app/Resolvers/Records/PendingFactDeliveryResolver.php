<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\PendingFactDelivery;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Carbon\CarbonImmutable;

/**
 * The PendingFactDelivery records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingFactDelivery>
 *
 * @method PendingFactDeliveryResolver one(string $id)
 * @method PendingFactDeliveryResolver option(string $id)
 * @method PendingFactDeliveryResolver collection(string ...$ids)
 * @method PendingFactDeliveryResolver paginator(RecordPage $page, string ...$ids)
 * @method PendingFactDeliveryResolver due(list|null $ids, int $limit)
 */
class PendingFactDeliveryResolver extends ModelResolver
{
    /**
     * @return class-string<PendingFactDelivery>
     */
    public static function modelClass(): string
    {
        return PendingFactDelivery::class;
    }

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
