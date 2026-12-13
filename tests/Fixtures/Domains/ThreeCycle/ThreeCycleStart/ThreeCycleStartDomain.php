<?php

declare(strict_types=1);

namespace Tests\Fixtures\Domains\ThreeCycle\ThreeCycleStart;

use App\Engine\Domains\DependencyDeclaration;
use App\Deprecated\Domains\Domain;
use Tests\Fixtures\Domains\ThreeCycle\ThreeCycleMiddle\ThreeCycleMiddleDomain;

final class ThreeCycleStartDomain extends Domain
{
    public function description(): string
    {
        return 'A fixture domain in a cycle of three.';
    }

    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [ThreeCycleMiddleDomain::class],
        );
    }
}
