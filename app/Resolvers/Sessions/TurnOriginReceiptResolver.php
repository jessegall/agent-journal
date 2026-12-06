<?php

declare(strict_types=1);

namespace App\Resolvers\Sessions;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Sessions\Generated\TurnOriginReceiptResolverMakers;
use App\Sessions\Models\TurnOriginReceipt;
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
}
