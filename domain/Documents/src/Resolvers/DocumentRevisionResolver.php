<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use Domain\Documents\Models\DocumentRevision;
use Domain\Documents\Resolvers\Generated\DocumentRevisionResolverMakers;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The DocumentRevision records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in DocumentRevisionResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<DocumentRevision>
 *
 * @method static DocumentRevisionResolver<DocumentRevision> & RecordResolver<DocumentRevision> oneById(string $id)
 * @method static DocumentRevisionResolver<Option<DocumentRevision>> & OptionResolver<DocumentRevision> optionalById(string $id)
 * @method static DocumentRevisionResolver<Collection<int, DocumentRevision>> & CollectionResolver<DocumentRevision> manyById(string ...$ids)
 * @method static DocumentRevisionResolver<LengthAwarePaginator<int, DocumentRevision>> & PaginatorResolver<DocumentRevision> pageById(RecordPage $page, string ...$ids)
 * @method static DocumentRevisionResolver<int> bodyBytesFor(string $id)
 * @method static DocumentRevisionResolver<string> bodyFor(string $id)
 */
class DocumentRevisionResolver extends ModelResolver implements SubjectResolver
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
