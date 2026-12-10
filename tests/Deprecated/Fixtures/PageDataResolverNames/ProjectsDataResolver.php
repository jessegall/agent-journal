<?php

declare(strict_types=1);

namespace Tests\Fixtures\PageDataResolverNames;

use App\Deprecated\Http\Pages\PageDataResolver;

/**
 * A page's list of project names, named for its data: the check leaves it alone.
 *
 * @extends PageDataResolver<list<string>>
 */
final class ProjectsDataResolver extends PageDataResolver
{
    /**
     * @return list<string>
     */
    protected function resolveValue(): array
    {
        return ['Orchard'];
    }
}
