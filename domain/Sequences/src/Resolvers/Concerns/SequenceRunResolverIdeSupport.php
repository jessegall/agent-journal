<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Sequences\Models\SequenceRun;
use Domain\Sequences\Resolvers\SequenceRunResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of SequenceRunResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait SequenceRunResolverIdeSupport
{
    /**
     * @return class-string<SequenceRun>
     */
    public static function modelClass(): string
    {
        return SequenceRun::class;
    }

    /**
     * The SequenceRun of the id; a missing one is refused by name.
     *
     * @return SequenceRunResolver<SequenceRun>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SequenceRun of the id, or none.
     *
     * @return SequenceRunResolver<Option<SequenceRun>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SequenceRun of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return SequenceRunResolver<Collection<int, SequenceRun>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
