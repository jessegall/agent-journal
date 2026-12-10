<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Optional\Twice;

use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\Optional\OptionalDependency\OptionalDependencyDomain;

final class TwiceDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires OptionalDependency and optionally requires it too.';
    }

    public function requires(): array
    {
        return [OptionalDependencyDomain::class];
    }

    public function optionalRequires(): array
    {
        return [OptionalDependencyDomain::class];
    }
}
