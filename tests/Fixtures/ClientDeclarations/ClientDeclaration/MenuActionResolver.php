<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\ClientDeclaration;

use App\Deprecated\Support\Resolver\AbstractResolver;

/**
 * The fixture Edit choice a record menu item makes from its subject.
 *
 * @extends AbstractResolver<null>
 */
final class MenuActionResolver extends AbstractResolver
{
    protected function resolveValue(): null
    {
        return null;
    }
}
