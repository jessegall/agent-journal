<?php

declare(strict_types=1);

namespace Tests\Fixtures\ResolverProps;

use App\Http\Pages\Resolver;

/**
 * Resolves a note's title, counting each time it is made.
 *
 * @extends Resolver<string>
 */
final class NoteTitleResolver extends Resolver
{
    public function __construct(ResolverCalls $calls)
    {
        $calls->count++;
    }

    protected function resolveValue(): string
    {
        return 'Groceries';
    }
}
