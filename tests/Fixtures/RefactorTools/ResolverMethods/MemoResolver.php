<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResolverMethods;

use App\Support\Resolver\ModelResolver;

/**
 * The resolver of the memo model, before its methods are written as @method lines.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Memo>
 */
final class MemoResolver extends ModelResolver
{
    public static function modelClass(): string
    {
        return Memo::class;
    }
}
