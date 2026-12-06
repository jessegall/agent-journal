<?php

declare(strict_types=1);

namespace Tests\Fixtures\RequestScope;

use App\Http\Pages\Resolver;
use Illuminate\Container\Attributes\Scoped;

/**
 * @extends Resolver<string|null>
 */
#[Scoped]
final class ScopedResolver extends Resolver
{
    public int $calls = 0;

    protected function resolveValue(): string|null
    {
        $this->calls++;

        return $this->calls === 1 ? null : 'read again';
    }
}
