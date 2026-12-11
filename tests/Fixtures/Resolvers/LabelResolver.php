<?php

declare(strict_types=1);

namespace Tests\Fixtures\Resolvers;

use App\Deprecated\Support\Resolver\AbstractResolver;

/**
 * A resolver of one label from nothing: the resolver classes test passes it.
 *
 * @extends AbstractResolver<string>
 */
final class LabelResolver extends AbstractResolver
{
    protected function resolveValue(): string
    {
        return 'label';
    }
}
