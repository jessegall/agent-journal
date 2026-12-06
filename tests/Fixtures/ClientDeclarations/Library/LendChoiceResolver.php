<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Support\Resolver\AbstractResolver;


/**
 * The fixture Lend choice a bookcase menu item makes from its subject.
 *
 * @extends AbstractResolver<null>
 */
final class LendChoiceResolver extends AbstractResolver
{
    protected function resolveValue(): null
    {
        return null;
    }
}
