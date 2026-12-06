<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Sessions\Models\SessionTurn;
use App\Sessions\Models\TurnOriginReceipt;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;

/**
 * The TurnOriginReceipt records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, TurnOriginReceipt>
 *
 * @method TurnOriginReceiptResolver one(string $id)
 * @method TurnOriginReceiptResolver option(string $id)
 * @method TurnOriginReceiptResolver collection(string ...$ids)
 * @method TurnOriginReceiptResolver paginator(RecordPage $page, string ...$ids)
 * @method TurnOriginReceiptResolver matchingKeys(SessionTurn $turn, list $keys)
 */
class TurnOriginReceiptResolver extends ModelResolver
{
    /**
     * @return class-string<TurnOriginReceipt>
     */
    public static function modelClass(): string
    {
        return TurnOriginReceipt::class;
    }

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
