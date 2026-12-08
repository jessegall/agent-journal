<?php

declare(strict_types=1);

namespace App\Resolvers\Records\Concerns;

use App\Records\Models\AssignmentRecord;
use App\Resolvers\Records\AssignmentRecordResolver;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of AssignmentRecordResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait AssignmentRecordResolverIdeSupport
{
    /**
     * @return class-string<AssignmentRecord>
     */
    public static function modelClass(): string
    {
        return AssignmentRecord::class;
    }

    /**
     * The AssignmentRecord of the id; a missing one is refused by name.
     *
     * @return AssignmentRecordResolver<AssignmentRecord>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The AssignmentRecord of the id, or none.
     *
     * @return AssignmentRecordResolver<Option<AssignmentRecord>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every AssignmentRecord of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return AssignmentRecordResolver<Collection<int, AssignmentRecord>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
