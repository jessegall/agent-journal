<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Domain\Documents\Models\DocumentRevision;

/**
 * The DocumentRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, DocumentRevision>
 *
 * @method DocumentRevisionResolver one(string $id)
 * @method DocumentRevisionResolver option(string $id)
 * @method DocumentRevisionResolver collection(string ...$ids)
 * @method DocumentRevisionResolver paginator(RecordPage $page, string ...$ids)
 * @method DocumentRevisionResolver bodyBytesFor(string $id)
 * @method DocumentRevisionResolver bodyFor(string $id)
 */
class DocumentRevisionResolver extends ModelResolver
{
    /**
     * @return class-string<DocumentRevision>
     */
    public static function modelClass(): string
    {
        return DocumentRevision::class;
    }

    /**
     * The revision body's stored length in bytes, without loading the body.
     *
     * @return DocumentRevisionResolver<int>
     */
    protected static function scopeBodyBytesFor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readBodyBytesFor($query, $id));
    }

    /**
     * @param  JournalBuilder<DocumentRevision>  $query
     */
    private static function readBodyBytesFor(JournalBuilder $query, string $id): int
    {
        return (int) $query->whereKey($id)->withBodyBytes()->value('body_bytes');
    }

    /**
     * The revision's body.
     *
     * @return DocumentRevisionResolver<string>
     */
    protected static function scopeBodyFor(string $id): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readBodyFor($query, $id));
    }

    /**
     * @param  JournalBuilder<DocumentRevision>  $query
     */
    private static function readBodyFor(JournalBuilder $query, string $id): string
    {
        return (string) $query->whereKey($id)->value('body');
    }
}
