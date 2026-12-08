<?php

declare(strict_types=1);

namespace App\Resolvers\Drivers;

use App\Drivers\Models\HookCall;
use App\Models\Support\JournalBuilder;
use App\Resolvers\Drivers\Scopes\HookCallResolverScopes;
use App\Support\Resolver\Delegates\CollectionResolver;
use App\Support\Resolver\Delegates\OneResolver;
use App\Support\Resolver\Delegates\OptionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The HookCall records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, HookCall>
 */
class HookCallResolver extends ModelResolver
{
    use HookCallResolverScopes;

    /**
     * @return class-string<HookCall>
     */
    public static function modelClass(): string
    {
        return HookCall::class;
    }

    /**
     * The HookCall of the id; a missing one is refused by name.
     *
     * @return HookCallResolver<HookCall>
     */
    public static function one(string $id): self
    {
        return self::delegateTo(OneResolver::byId($id));
    }

    /**
     * The HookCall of the id, or none.
     *
     * @return HookCallResolver<Option<HookCall>>
     */
    public static function option(string $id): self
    {
        return self::delegateTo(OptionResolver::byId($id));
    }

    /**
     * Every HookCall of the ids, in key order; a missing one is refused by name.
     *
     * @return HookCallResolver<Collection<int, HookCall>>
     */
    public static function collection(string ...$ids): self
    {
        return self::delegateTo(CollectionResolver::byId(...$ids));
    }

    /**
     * The recorded call of this hook id.
     *
     * @return ScopedRecordSelection<HookCall>
     */
    public static function forHookId(string $hookId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forHookId($hookId));
    }
}
