<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\DependencyDeclaration;
use Override;

/**
 * A test domain with a tool that needs the test domain, and one that needs nothing.
 */
final readonly class BookendsDomain extends CircleTestDomain
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            optional: [
                TestDomain::class,
            ],
        );
    }

    #[Override]
    public function mcpTools(): array
    {
        return [
            BookendTool::class,
            BoxedBookendTool::class,
        ];
    }
}
