<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverProps;

use App\Deprecated\Http\Pages\PageDataResolver;


/**
 * Resolves a note's title, counting each time it is made.
 *
 * @extends PageDataResolver<string>
 */
final class NoteTitleResolver extends PageDataResolver
{
    public function __construct(ResolverCallCounter $calls)
    {
        $calls->count++;
    }

    protected function resolveValue(): string
    {
        return 'Groceries';
    }
}
