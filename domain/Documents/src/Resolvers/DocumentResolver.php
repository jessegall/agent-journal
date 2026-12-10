<?php

declare(strict_types=1);

namespace Domain\Documents\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Documents\Models\Document;
use Domain\Documents\Resolvers\Concerns\DocumentResolverIdeSupport;
use Domain\Documents\Resolvers\Scopes\DocumentResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use App\Actors\ActorReference;
use Carbon\CarbonImmutable;

/**
 * The Document records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Document>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static DocumentResolver<Document> one(string $id)
 * @method static DocumentResolver<Option<Document>> option(string $id)
 * @method static DocumentResolver<Collection<int, Document>> collection(string|iterable ...$ids)
 * @method DocumentResolver<T> byId(string $id)
 * @method DocumentResolver<T> byIds(list<string> $ids)
 * @method DocumentResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method DocumentResolver<T> ignoringMissing()
 * @method DocumentResolver<T> sharedPublished()
 * @method DocumentResolver<T> withNumber(int $number)
 * @method DocumentResolver<T> withDraftHeldBy(ActorReference $author)
 * @method DocumentResolver<T> changedBetween(CarbonImmutable $from, CarbonImmutable $until)
 * @method DocumentResolver<T> numberedInJournal(int $number)
 * @method DocumentResolver<T> withReference(string|int $reference)
 * @method DocumentResolver<T> oldestFirst()
 * @method DocumentResolver<T> newestFirst()
 * @method DocumentResolver<T> acrossProjects()
 * @method DocumentResolver<T> createdBefore(CarbonImmutable $moment)
 * @method DocumentResolver<T> createdAfter(CarbonImmutable $moment)
 * @method DocumentResolver<T> updatedSince(CarbonImmutable $moment)
 * @method DocumentResolver<T> ofNumberGroup(string $numberGroupId)
 * @method DocumentResolver<T> ofProject(string $projectId)
 */
class DocumentResolver extends ModelResolver
{
    /**
     * @return class-string<Document>
     */
    public static function modelClass(): string
    {
        return Document::class;
    }
}
