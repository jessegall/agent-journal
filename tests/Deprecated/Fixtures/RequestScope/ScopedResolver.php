<?php

declare(strict_types=1);

namespace Tests\Fixtures\RequestScope;

use App\Deprecated\Support\Resolver\AbstractResolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends AbstractResolver<string|null>
 */
#[Scoped]
final class ScopedResolver extends AbstractResolver
{
    public int $calls = 0;

    protected function resolveValue(): string|null
    {
        $this->calls++;

        return $this->calls === 1 ? null : 'read again';
    }
}
