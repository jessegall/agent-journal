<?php

declare(strict_types=1);

namespace App\Resolvers\Drivers;

use App\Drivers\Models\HookCall;
use App\Resolvers\Contracts\SubjectResolver;
use App\Resolvers\Drivers\Generated\HookCallResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The HookCall records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in HookCallResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<HookCall>
 *
 * @method static HookCallResolver<HookCall> & RecordResolver<HookCall> oneById(string $id)
 * @method static HookCallResolver<Option<HookCall>> & OptionResolver<HookCall> optionalById(string $id)
 * @method static HookCallResolver<Collection<int, HookCall>> & CollectionResolver<HookCall> manyById(string ...$ids)
 * @method static HookCallResolver<LengthAwarePaginator<int, HookCall>> & PaginatorResolver<HookCall> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<HookCall, HookCallResolver<HookCall> & RecordResolver<HookCall>, HookCallResolver<Option<HookCall>> & OptionResolver<HookCall>, HookCallResolver<Collection<int, HookCall>> & CollectionResolver<HookCall>, HookCallResolver<LengthAwarePaginator<int, HookCall>> & PaginatorResolver<HookCall>> forHookId(string $hookId)
 */
class HookCallResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use HookCallResolverMakers<T>
     */
    use HookCallResolverMakers;

    /**
     * The recorded call of this hook id.
     *
     * @return ScopedRecordSelection<HookCall, HookCallResolver<HookCall> & RecordResolver<HookCall>, HookCallResolver<Option<HookCall>> & OptionResolver<HookCall>, HookCallResolver<Collection<int, HookCall>> & CollectionResolver<HookCall>, HookCallResolver<LengthAwarePaginator<int, HookCall>> & PaginatorResolver<HookCall>>
     */
    protected static function scopeForHookId(string $hookId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forHookId($hookId));
    }
}
