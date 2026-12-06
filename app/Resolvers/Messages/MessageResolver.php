<?php

declare(strict_types=1);

namespace App\Resolvers\Messages;

use App\Messages\Models\Message;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Messages\Generated\MessageResolverMakers;
use App\Support\Resolver\ModelResolver;

/**
 * The Message records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in MessageResolverMakers, which make:resolver rewrites.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<Message>
 */
class MessageResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use MessageResolverMakers<T>
     */
    use MessageResolverMakers;
}
