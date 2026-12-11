<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\Optional\OptionalConsumer;

use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\Optional\OptionalDependency\OptionalDependencyDomain;

final class OptionalConsumerDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that optionally requires OptionalDependency.';
    }

    public function requires(): array
    {
        return [];
    }

    public function optionalRequires(): array
    {
        return [OptionalDependencyDomain::class];
    }
}
