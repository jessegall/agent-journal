<?php

declare(strict_types=1);

namespace App\Resolvers\Skills;

use App\Models\Support\JournalBuilder;
use App\Resolvers\Skills\Scopes\SkillRefreshRequestResolverScopes;
use App\Skills\Models\SkillRefreshRequest;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The SkillRefreshRequest records a caller may read: every method reads within them.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, SkillRefreshRequest>
 */
class SkillRefreshRequestResolver extends ModelResolver
{
    use SkillRefreshRequestResolverScopes;

    /**
     * @return class-string<SkillRefreshRequest>
     */
    public static function modelClass(): string
    {
        return SkillRefreshRequest::class;
    }

    /**
     * The SkillRefreshRequest of the id; a missing one is refused by name.
     *
     * @return SkillRefreshRequestResolver<SkillRefreshRequest>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The SkillRefreshRequest of the id, or none.
     *
     * @return SkillRefreshRequestResolver<Option<SkillRefreshRequest>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every SkillRefreshRequest of the ids, in key order; a missing one is refused by name.
     *
     * @return SkillRefreshRequestResolver<Collection<int, SkillRefreshRequest>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * Whether a skill refresh waits.
     *
     * @return SkillRefreshRequestResolver<bool>
     */
    public static function hasPending(): self
    {
        return self::reading(static fn (JournalBuilder $query) => self::readHasPending($query));
    }

    /**
     * @param  JournalBuilder<SkillRefreshRequest>  $query
     */
    private static function readHasPending(JournalBuilder $query): bool
    {
        return $query->pending()->exists();
    }
}
