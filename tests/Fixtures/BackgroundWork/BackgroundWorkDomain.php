<?php

declare(strict_types=1);

namespace Tests\Fixtures\BackgroundWork;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;

/**
 * Gives the journal three works, the first of which always fails.
 */
#[Registers(extensions: [FailingWork::class, CountedWork::class, LinkWork::class])]
final readonly class BackgroundWorkDomain extends CircleTestDomain
{
    /**
     * It stands on nothing.
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
