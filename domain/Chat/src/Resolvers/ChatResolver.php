<?php

declare(strict_types=1);

namespace Domain\Chat\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Data\RecordIdentity;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Chat\Exceptions\ChatUnavailable;
use Domain\Chat\Models\Chat;
use Domain\Chat\Resolvers\Scopes\ChatResolverScopes;
use Exception;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Chat records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Chat>
 */
class ChatResolver extends ModelResolver
{
    use ChatResolverScopes;

    /**
     * @return class-string<Chat>
     */
    public static function modelClass(): string
    {
        return Chat::class;
    }

    /**
     * The Chat of the id; a missing one is refused by name.
     *
     * @return ChatResolver<Chat>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Chat of the id, or none.
     *
     * @return ChatResolver<Option<Chat>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Chat of the ids, in key order; a missing one is refused by name.
     *
     * @return ChatResolver<Collection<int, Chat>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The chat that holds the message.
     *
     * @return ScopedRecordSelection<Chat>
     */
    public static function holdingMessage(string $messageId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->holdingMessage($messageId));
    }

    /**
     * The chat that shows an entry of the source.
     *
     * @return ScopedRecordSelection<Chat>
     */
    public static function showingSource(RecordIdentity $source): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->showingSource($source));
    }

    /**
     * These chats with their question entries.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Chat>
     */
    public static function withQuestionEntries(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->withQuestionEntries($ids));
    }

    /**
     * A chat that is not there is one the caller is not attached to.
     */
    protected static function missing(string $id): Exception
    {
        return ChatUnavailable::notAttached($id);
    }
}
