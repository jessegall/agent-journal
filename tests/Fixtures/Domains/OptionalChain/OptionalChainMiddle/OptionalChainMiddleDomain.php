<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\OptionalChain\OptionalChainMiddle;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\OptionalChain\OptionalChainEnd\OptionalChainEndDomain;

final class OptionalChainMiddleDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain that requires Gamma.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [OptionalChainEndDomain::class],
        );
    }
}
