<?php

declare(strict_types=1);

namespace Tests\Fixtures\RequestScope;

use App\Http\Pages\Resolver;

/**
 * @extends Resolver<string>
 */
final class UnscopedResolver extends Resolver
{
    protected function resolveValue(): string
    {
        return 'label';
    }
}
