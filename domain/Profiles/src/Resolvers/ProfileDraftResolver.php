<?php

declare(strict_types=1);

namespace Domain\Profiles\Resolvers;

use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Domain\Profiles\Models\ProfileDraft;
use Domain\Profiles\Resolvers\Scopes\ProfileDraftResolverScopes;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The ProfileDraft records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, ProfileDraft>
 */
class ProfileDraftResolver extends ModelResolver
{
    use ProfileDraftResolverScopes;

    /**
     * @return class-string<ProfileDraft>
     */
    public static function modelClass(): string
    {
        return ProfileDraft::class;
    }

    /**
     * The ProfileDraft of the id; a missing one is refused by name.
     *
     * @return ProfileDraftResolver<ProfileDraft>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The ProfileDraft of the id, or none.
     *
     * @return ProfileDraftResolver<Option<ProfileDraft>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every ProfileDraft of the ids, in key order; a missing one is refused by name.
     *
     * @param  string|iterable<mixed>  ...$ids  ids one by one, in lists or in nested lists
     * @return ProfileDraftResolver<Collection<int, ProfileDraft>>
     */
    public static function collection(string|iterable ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }
}
