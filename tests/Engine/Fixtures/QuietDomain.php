<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;

/**
 * A test domain that disables the test domain and a tool of another one.
 */
#[Registers(disables: [TestDomain::class, BookendTool::class])]
final readonly class QuietDomain extends CircleTestDomain
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(required: [BookendsDomain::class]);
    }
}
