<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sessions\Generated\TurnOriginReceiptResolverMakers;
use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnOriginReceipt;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;

/**
 * The TurnOriginReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in TurnOriginReceiptResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<TurnOriginReceipt>
 */
class TurnOriginReceiptResolver extends ModelResolver implements ResolvesRecordsContract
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
    public static function matchingKeys(SessionTurn $turn, array $keys): self
    {
        return new self(static fn (JournalBuilder $query) => self::readMatchingKeys($query, $turn, $keys));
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
