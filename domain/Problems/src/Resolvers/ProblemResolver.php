<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Support\Resolver\ModelResolver;
use Domain\Problems\Models\Problem;
use Domain\Problems\Resolvers\Concerns\ProblemResolverIdeSupport;
use Domain\Problems\Resolvers\Scopes\ProblemResolverScopes;
use PhpOption\Option;
use Illuminate\Support\Collection;
use App\Support\Resolver\Enums\ReadLock;
use Domain\Problems\Data\ProblemSubject;
use App\Actors\ActorReference;
use App\Support\Data\RecordIdentity;
use Carbon\CarbonImmutable;

/**
 * The Problem records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Problem>
 *
 * Written by php tools/refactor resolver-methods:
 * @method static ProblemResolver<Problem> one(string $id)
 * @method static ProblemResolver<Option<Problem>> option(string $id)
 * @method static ProblemResolver<Collection<int, Problem>> collection(string|iterable ...$ids)
 * @method ProblemResolver<T> byId(string $id)
 * @method ProblemResolver<T> byIds(list<string> $ids)
 * @method ProblemResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProblemResolver<T> ignoringMissing()
 * @method ProblemResolver<T> ofActiveKeys(list<string> $keys)
 * @method ProblemResolver<T> oldestFirst()
 * @method ProblemResolver<T> activeFor(ProblemSubject $subject)
 * @method ProblemResolver<T> active()
 * @method ProblemResolver<T> closedAsCleared()
 * @method ProblemResolver<T> closedAsFixed()
 * @method ProblemResolver<T> ignoredBy(ActorReference $owner)
 * @method ProblemResolver<T> withIgnoresBy(ActorReference $owner)
 * @method ProblemResolver<T> handedTo(ActorReference $recipient)
 * @method ProblemResolver<T> withMessage(RecordIdentity $message)
 * @method ProblemResolver<T> newestFirst()
 * @method ProblemResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProblemResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProblemResolver<T> updatedSince(CarbonImmutable $moment)
 */
class ProblemResolver extends ModelResolver
{
    /**
     * @return class-string<Problem>
     */
    public static function modelClass(): string
    {
        return Problem::class;
    }
}
