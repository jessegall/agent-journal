<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Models\Support\JournalBuilder;
use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Records\Scopes\PendingFactDeliveryResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use PhpOption\Option;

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
    use PendingFactDeliveryResolverScopes;

    /**
     * @return class-string<PendingFactDelivery>
     */
    public static function modelClass(): string
    {
        return PendingFactDelivery::class;
    }

    /**
     * The PendingFactDelivery of the id; a missing one is refused by name.
     *
     * @return PendingFactDeliveryResolver<PendingFactDelivery>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The PendingFactDelivery of the id, or none.
     *
     * @return PendingFactDeliveryResolver<Option<PendingFactDelivery>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every PendingFactDelivery of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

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
     * The due deliveries, of these ids when given, oldest due first.
     *
     * @param  list<string>|null  $ids
     * @return PendingFactDeliveryResolver<list<PendingFactDelivery>>
     */
    public static function due(array|null $ids, int $limit): self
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
