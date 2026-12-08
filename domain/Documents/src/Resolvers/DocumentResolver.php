<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Models\Support\JournalBuilder;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\Scopes\DocumentResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Document records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Document>
 */
class DocumentResolver extends ModelResolver
{
    use DocumentResolverScopes;

    /**
     * @return class-string<Document>
     */
    public static function modelClass(): string
    {
        return Document::class;
    }

    /**
     * The Document of the id; a missing one is refused by name.
     *
     * @return DocumentResolver<Document>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Document of the id, or none.
     *
     * @return DocumentResolver<Option<Document>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Document of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return DocumentResolver<Collection<int, Document>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * Whether the document with this id is shared and published.
     *
     * @return DocumentResolver<bool>
     */
    public static function isSharedPublished(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readIsSharedPublished($query, $id));
    }

    /**
     * @param  JournalBuilder<Document>  $query
     */
    private static function readIsSharedPublished(JournalBuilder $query, string $id): bool
    {
        return $query->sharedPublished()->whereKey($id)->exists();
    }

    /**
     * These documents with their current revision's card.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Document>
     */
    public static function amongWithRevisionCards(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevisionCard());
    }

    /**
     * These documents with their current revision.
     *
     * @param  list<string>  $ids
     * @return ScopedRecordSelection<Document>
     */
    public static function amongWithCurrentRevision(array $ids): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($ids)->withCurrentRevision());
    }

    /**
     * The published document with this number and its draft.
     *
     * @return ScopedRecordSelection<Document>
     */
    public static function publishedNumberedWithDraft(int $number): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query
            ->sharedPublished()
            ->withDraft()
            ->withNumber($number));
    }

    /**
     * The documents published and shared with the caller.
     */
    public function sharedPublished(): static
    {
        return $this->within(self::scopeSharedPublished());
    }

    /**
     * The documents with their current revision loaded.
     */
    public function withCurrentRevision(): static
    {
        return $this->within(self::scopeWithCurrentRevision());
    }
}
