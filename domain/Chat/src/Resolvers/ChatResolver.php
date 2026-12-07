<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Models\Chat;
use Exception;

/**
 * The Chat records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Chat>
 *
 * @method ChatResolver one(string $id)
 * @method ChatResolver option(string $id)
 * @method ChatResolver collection(string ...$ids)
 * @method ChatResolver paginator(RecordPage $page, string ...$ids)
 */
class ChatResolver extends ModelResolver
{
    /**
     * @return class-string<Chat>
     */
    public static function modelClass(): string
    {
        return Chat::class;
    }

    /**
     * A chat that is not there is one the caller is not attached to.
     */
    protected static function missing(string $id): Exception
    {
        return ChatUnavailable::notAttached($id);
    }
}
