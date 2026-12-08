<?php

declare(strict_types=1);

namespace Domain\Integrations\Resolvers\Concerns;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The reads by id of GithubImportResolver, typed for the editor and PHPStan: each names what resolve() gives after it.
 */
trait GithubImportResolverIdeSupport
{
    /**
     * @return class-string<GithubImport>
     */
    public static function modelClass(): string
    {
        return GithubImport::class;
    }

    /**
     * The GithubImport of the id; a missing one is refused by name.
     *
     * @return GithubImportResolver<GithubImport>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The GithubImport of the id, or none.
     *
     * @return GithubImportResolver<Option<GithubImport>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every GithubImport of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return GithubImportResolver<Collection<int, GithubImport>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
