<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\PendingFactDelivery;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PendingFactDelivery records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, PendingFactDelivery>
 *
 * @method PendingFactDeliveryResolver<PendingFactDelivery> one(string $id)
 * @method PendingFactDeliveryResolver<Option<PendingFactDelivery>> option(string $id)
 * @method PendingFactDeliveryResolver collection(string ...$ids)
 * @method PendingFactDeliveryResolver paginator(RecordPage $page, string ...$ids)
 * @method PendingFactDeliveryResolver<list<PendingFactDelivery>> due(list|null $ids, int $limit)
 *
 * @phpstan-method PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>> collection(string ...$ids)
 * @phpstan-method PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>> paginator(RecordPage $page, string ...$ids)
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
