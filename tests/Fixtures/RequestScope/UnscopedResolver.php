<?php

declare(strict_types=1);

namespace Tests\Fixtures\RequestScope;

use App\Support\Resolver\AbstractResolver;


/**
 * @extends AbstractResolver<string>
 */
final class UnscopedResolver extends AbstractResolver
{
    protected function resolveValue(): string
    {
        return 'label';
    }
}
