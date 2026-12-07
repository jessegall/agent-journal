<?php

declare(strict_types=1);

namespace App\Resolvers\Drivers;

use App\Drivers\Models\HookCall;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\ScopedRecordSelection;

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
    public static function forHookId(string $hookId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->forHookId($hookId));
    }
}
