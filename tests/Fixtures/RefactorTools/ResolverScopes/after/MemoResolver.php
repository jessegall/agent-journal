<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\ResolverScopes;

use App\Support\Resolver\ModelResolver;
use Tests\Fixtures\RefactorTools\ResolverScopes\Scopes\MemoResolverScopes;

/**
 * The resolver of the memo model, which does not use a scopes trait yet.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, Memo>
 */
final class MemoResolver extends ModelResolver
{
    use MemoResolverScopes;
    public static function modelClass(): string
    {
        return Memo::class;
    }
}
