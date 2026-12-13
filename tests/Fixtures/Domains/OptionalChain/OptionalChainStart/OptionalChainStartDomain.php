<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\OptionalChain\OptionalChainStart;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\OptionalChain\OptionalChainMiddle\OptionalChainMiddleDomain;

final class OptionalChainStartDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that optionally requires Beta.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    public function optionalRequires(): array
    {
        return [OptionalChainMiddleDomain::class];
    }
}
