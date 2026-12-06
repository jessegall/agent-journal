<?php

declare(strict_types=1);

namespace App\Resolvers\Drivers;

use App\Drivers\Models\HookCall;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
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
 *
 * @method HookCallResolver one(string $id)
 * @method HookCallResolver option(string $id)
 * @method HookCallResolver collection(string ...$ids)
 * @method HookCallResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forHookId(string $hookId)
 */
class HookCallResolver extends ModelResolver
{
    /**
     * @return class-string<HookCall>
     */
    public static function modelClass(): string
    {
        return HookCall::class;
    }

    /**
     * The recorded call of this hook id.
     *
     * @return ScopedRecordSelection<HookCall>
     */
    protected static function scopeForHookId(string $hookId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forHookId($hookId));
    }
}
