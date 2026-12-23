<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;

/**
 * A domain that lets actors of another journal in, whose origins a test sets.
 */
#[Registers(extensions: [KnownOrigins::class])]
final readonly class OutsidersDomain extends CircleTestDomain
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
