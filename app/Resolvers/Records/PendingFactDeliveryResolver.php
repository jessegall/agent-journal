<?php

declare(strict_types=1);

namespace App\Resolvers\Records;

use App\Records\Models\PendingFactDelivery;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Records\Generated\PendingFactDeliveryResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ReadLock;
use App\Support\Resolver\RecordPage;
use Carbon\CarbonImmutable;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The PendingFactDelivery records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in PendingFactDeliveryResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<PendingFactDelivery>
 *
 * @method static PendingFactDeliveryResolver<PendingFactDelivery> & RecordResolver<PendingFactDelivery> oneById(string $id)
 * @method static PendingFactDeliveryResolver<Option<PendingFactDelivery>> & OptionResolver<PendingFactDelivery> optionalById(string $id)
 * @method static PendingFactDeliveryResolver<Collection<int, PendingFactDelivery>> & CollectionResolver<PendingFactDelivery> manyById(string ...$ids)
 * @method static PendingFactDeliveryResolver<LengthAwarePaginator<int, PendingFactDelivery>> & PaginatorResolver<PendingFactDelivery> pageById(RecordPage $page, string ...$ids)
 * @method static PendingFactDeliveryResolver<list<PendingFactDelivery>> lockedDue(list<string>|null $ids, int $limit)
 */
class PendingFactDeliveryResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeLockedDue(array|null $ids, int $limit): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readLockedDue($query, $ids, $limit));
    }

    /**
     * @param  JournalBuilder<PendingFactDelivery>  $query
     * @param  list<string>|null  $ids
     * @return list<PendingFactDelivery>
     */
    private static function readLockedDue(JournalBuilder $query, array|null $ids, int $limit): array
    {
        $query = $query->due(CarbonImmutable::now())->oldestDueFirst()->limit($limit)->locked(ReadLock::SkipLocked);

        if ($ids !== null) {
            $query->whereKey($ids);
        }

        return array_values($query->get()->all());
    }
}
