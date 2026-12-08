<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Integrations\Models\GithubHandover;
use Domain\Integrations\Resolvers\GithubHandoverResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of GithubHandoverResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait GithubHandoverResolverIdeSupport
{
    /**
     * @return class-string<GithubHandover>
     */
    public static function modelClass(): string
    {
        return GithubHandover::class;
    }

    /**
     * The GithubHandover of the id; a missing one is refused by name.
     *
     * @return GithubHandoverResolver<GithubHandover>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The GithubHandover of the id, or none.
     *
     * @return GithubHandoverResolver<Option<GithubHandover>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every GithubHandover of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return GithubHandoverResolver<Collection<int, GithubHandover>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
