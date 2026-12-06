<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Resolvers\Generated\DocumentRevisionResolverMakers;

/**
 * The DocumentRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in DocumentRevisionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<DocumentRevision>
 */
class DocumentRevisionResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use DocumentRevisionResolverMakers<T>
     */
    use DocumentRevisionResolverMakers;

    /**
     * The revision body's stored length in bytes, without loading the body.
     *
     * @return DocumentRevisionResolver<int>
     */
    public static function bodyBytesOf(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readBodyBytesOf($query, $id));
    }

    /**
     * @param  JournalBuilder<DocumentRevision>  $query
     */
    private static function readBodyBytesOf(JournalBuilder $query, string $id): int
    {
        return (int) $query->whereKey($id)->withBodyBytes()->value('body_bytes');
    }

    /**
     * The revision's body.
     *
     * @return DocumentRevisionResolver<string>
     */
    public static function bodyOf(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readBodyOf($query, $id));
    }

    /**
     * @param  JournalBuilder<DocumentRevision>  $query
     */
    private static function readBodyOf(JournalBuilder $query, string $id): string
    {
        return (string) $query->whereKey($id)->value('body');
    }
}
