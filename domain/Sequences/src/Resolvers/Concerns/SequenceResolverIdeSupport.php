<?php

declare(strict_types=1);

namespace Domain\Sequences\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Sequences\Models\Sequence;
use Domain\Sequences\Resolvers\SequenceResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of SequenceResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait SequenceResolverIdeSupport
{
    /**
     * @return class-string<Sequence>
     */
    public static function modelClass(): string
    {
        return Sequence::class;
    }

    /**
     * The Sequence of the id; a missing one is refused by name.
     *
     * @return SequenceResolver<Sequence>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The Sequence of the id, or none.
     *
     * @return SequenceResolver<Option<Sequence>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every Sequence of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return SequenceResolver<Collection<int, Sequence>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
