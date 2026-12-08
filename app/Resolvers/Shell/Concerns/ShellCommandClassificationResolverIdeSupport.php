<?php

declare(strict_types=1);

namespace App\Resolvers\Shell\Concerns;

use App\Resolvers\Shell\ShellCommandClassificationResolver;
use App\Shell\Models\ShellCommandClassification;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of ShellCommandClassificationResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait ShellCommandClassificationResolverIdeSupport
{
    /**
     * @return class-string<ShellCommandClassification>
     */
    public static function modelClass(): string
    {
        return ShellCommandClassification::class;
    }

    /**
     * The ShellCommandClassification of the id; a missing one is refused by name.
     *
     * @return ShellCommandClassificationResolver<ShellCommandClassification>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ShellCommandClassification of the id, or none.
     *
     * @return ShellCommandClassificationResolver<Option<ShellCommandClassification>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ShellCommandClassification of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ShellCommandClassificationResolver<Collection<int, ShellCommandClassification>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
