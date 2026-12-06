<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Http\Pages\Resolver;

/**
 * A resolver of one label from nothing: the resolver classes test passes it.
 *
 * @extends Resolver<string>
 */
final class LabelResolver extends Resolver
{
    protected function resolveValue(): string
    {
        return 'label';
    }
}
