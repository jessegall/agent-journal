<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Models\Chat;
use Exception;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Chat records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Chat>
 *
 * @method ChatResolver<Chat> one(string $id)
 * @method ChatResolver<Option<Chat>> option(string $id)
 * @method ChatResolver collection(string ...$ids)
 * @method ChatResolver paginator(RecordPage $page, string ...$ids)
 *
 * @phpstan-method ChatResolver<Collection<int, Chat>> collection(string ...$ids)
 * @phpstan-method ChatResolver<LengthAwarePaginator<int, Chat>> paginator(RecordPage $page, string ...$ids)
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
