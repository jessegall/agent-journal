<?php

declare(strict_types=1);

namespace App\Resolvers\Drivers;

use App\Drivers\Models\HookCall;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Resolvers\Drivers\Generated\HookCallResolverMakers;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Carbon\CarbonImmutable;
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
 * @implements ResolvesRecordsContract<HookCall>
 *
 * @method static ScopedRecords<HookCall, HookCallResolver<HookCall> & RecordResolver<HookCall>, HookCallResolver<Option<HookCall>> & OptionResolver<HookCall>, HookCallResolver<Collection<int, HookCall>> & CollectionResolver<HookCall>, HookCallResolver<LengthAwarePaginator<int, HookCall>> & PaginatorResolver<HookCall>> forHookId(string $hookId)
 */
class HookCallResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use HookCallResolverMakers<T>
     */
    use HookCallResolverMakers;

    /**
     * When the session's driver last called a hook, none before its first.
     *
     * @return HookCallResolver<CarbonImmutable|null>
     */
    public static function lastAtOf(string $sessionId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLastAtOf($query, $sessionId));
    }

    /**
     * @param  JournalBuilder<HookCall>  $query
     */
    private static function readLastAtOf(JournalBuilder $query, string $sessionId): CarbonImmutable|null
    {
        $last = $query->acrossEveryAgent()->forSession($sessionId)->max('created_at');

        if ($last === null) {
            return null;
        }

        return CarbonImmutable::parse((string) $last);
    }

    /**
     * The recorded call of this hook id.
     *
     * @return ScopedRecords<HookCall, HookCallResolver<HookCall> & RecordResolver<HookCall>, HookCallResolver<Option<HookCall>> & OptionResolver<HookCall>, HookCallResolver<Collection<int, HookCall>> & CollectionResolver<HookCall>, HookCallResolver<LengthAwarePaginator<int, HookCall>> & PaginatorResolver<HookCall>>
     */
    protected static function scopeForHookId(string $hookId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forHookId($hookId));
    }
}
