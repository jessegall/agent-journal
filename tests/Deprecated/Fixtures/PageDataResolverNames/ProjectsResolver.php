<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageDataResolverNames;

use App\Deprecated\Http\Pages\PageDataResolver;

/**
 * A page's list of project names, named without Data: the check finds it.
 *
 * @extends PageDataResolver<list<string>>
 */
final class ProjectsResolver extends PageDataResolver
{
    /**
     * @return list<string>
     */
    protected function resolveValue(): array
    {
        return ['Orchard'];
    }
}
