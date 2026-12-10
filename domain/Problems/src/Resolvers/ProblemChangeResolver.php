<?php

declare(strict_types=1);

namespace Domain\Problems\Resolvers;

use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Problems\Models\ProblemChange;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProblemChange records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProblemChange>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method static ProblemChangeResolver<ProblemChange> one(string $id)
 * @method static ProblemChangeResolver<Option<ProblemChange>> option(string $id)
 * @method static ProblemChangeResolver<Collection<int, ProblemChange>> collection(string|iterable<mixed> ...$ids)
 * @method ProblemChangeResolver<T> byId(string $id)
 * @method ProblemChangeResolver<T> byIds(list<string> $ids)
 * @method ProblemChangeResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method ProblemChangeResolver<T> ignoringMissing()
 * @method ProblemChangeResolver<T> newestSequenceFirst()
 * @method ProblemChangeResolver<T> oldestSequenceFirst()
 * @method ProblemChangeResolver<T> afterSequence(int $sequence)
 * @method ProblemChangeResolver<T> createdBefore(CarbonImmutable $moment)
 * @method ProblemChangeResolver<T> createdAfter(CarbonImmutable $moment)
 * @method ProblemChangeResolver<T> oldestFirst()
 * @method ProblemChangeResolver<T> newestFirst()
 * @method ProblemChangeResolver<T> updatedSince(CarbonImmutable $moment)
 */
class ProblemChangeResolver extends ModelResolver
{
    /**
     * @return class-string<ProblemChange>
     */
    public static function modelClass(): string
    {
        return ProblemChange::class;
    }
}
