<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Sessions\Generated\TurnOriginReceiptResolverMakers;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnOriginReceipt;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The TurnOriginReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TurnOriginReceiptResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<TurnOriginReceipt>
 *
 * @method static TurnOriginReceiptResolver<TurnOriginReceipt> & RecordResolver<TurnOriginReceipt> oneById(string $id)
 * @method static TurnOriginReceiptResolver<Option<TurnOriginReceipt>> & OptionResolver<TurnOriginReceipt> optionalById(string $id)
 * @method static TurnOriginReceiptResolver<Collection<int, TurnOriginReceipt>> & CollectionResolver<TurnOriginReceipt> manyById(string ...$ids)
 * @method static TurnOriginReceiptResolver<LengthAwarePaginator<int, TurnOriginReceipt>> & PaginatorResolver<TurnOriginReceipt> pageById(RecordPage $page, string ...$ids)
 * @method static TurnOriginReceiptResolver<list<string>> matchingKeys(SessionTurn $turn, list<string> $keys)
 */
class TurnOriginReceiptResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use TurnOriginReceiptResolverMakers<T>
     */
    use TurnOriginReceiptResolverMakers;

    /**
     * Which of these origin keys the turn already received.
     *
     * @param  list<string>  $keys
     * @return TurnOriginReceiptResolver<list<string>>
     */
    protected static function scopeMatchingKeys(SessionTurn $turn, array $keys): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readMatchingKeys($query, $turn, $keys));
    }

    /**
     * @param  JournalBuilder<TurnOriginReceipt>  $query
     * @param  list<string>  $keys
     * @return list<string>
     */
    private static function readMatchingKeys(JournalBuilder $query, SessionTurn $turn, array $keys): array
    {
        $found = $query->forOrigins($turn, $keys)->limit(count($keys))->pluck('origin_key')->all();

        $origins = array_map(strval(...), $found);

        return array_values($origins);
    }
}
