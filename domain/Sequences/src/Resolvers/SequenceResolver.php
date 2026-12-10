<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers;

use App\Support\Resolver\Enums\ReadLock;
use App\Support\Resolver\ModelResolver;
use Carbon\CarbonImmutable;
use Domain\Sequences\Exceptions\SequenceMissing;
use Domain\Sequences\Models\Sequence;
use Exception;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The Sequence records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Sequence>
 *
 * Written by php tools/refactor resolver-methods:
 *
 * @method static SequenceResolver<Sequence> one(string $id)
 * @method static SequenceResolver<Option<Sequence>> option(string $id)
 * @method static SequenceResolver<Collection<int, Sequence>> collection(string|iterable<mixed> ...$ids)
 * @method SequenceResolver<T> byId(string $id)
 * @method SequenceResolver<T> byIds(list<string> $ids)
 * @method SequenceResolver<T> locked(ReadLock $mode = ReadLock::Update)
 * @method SequenceResolver<T> ignoringMissing()
 * @method SequenceResolver<T> acrossProjects()
 * @method SequenceResolver<T> createdBefore(CarbonImmutable $moment)
 * @method SequenceResolver<T> createdAfter(CarbonImmutable $moment)
 * @method SequenceResolver<T> oldestFirst()
 * @method SequenceResolver<T> newestFirst()
 * @method SequenceResolver<T> updatedSince(CarbonImmutable $moment)
 * @method SequenceResolver<T> forSequenceRun(string $sequenceRunId)
 * @method SequenceResolver<T> ofProject(string $projectId)
 */
class SequenceResolver extends ModelResolver
{
    /**
     * @return class-string<Sequence>
     */
    public static function modelClass(): string
    {
        return Sequence::class;
    }

    protected static function missing(string $id): Exception
    {
        return SequenceMissing::forId($id);
    }
}
