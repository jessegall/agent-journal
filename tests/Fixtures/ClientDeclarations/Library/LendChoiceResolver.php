<?php

declare(strict_types=1);

namespace Tests\Fixtures\ClientDeclarations\Library;

use App\Http\Pages\Resolver;

/**
 * The fixture Lend choice a bookcase menu item makes from its subject.
 *
 * @extends Resolver<null>
 */
final class LendChoiceResolver extends Resolver
{
    protected function resolveValue(): null
    {
        return null;
    }
}
