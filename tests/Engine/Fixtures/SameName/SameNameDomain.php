<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures\SameName;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;

/**
 * A test domain with two commands of one short name.
 */
#[Registers(commands: [Left\CountShelvesCommand::class, Right\CountShelvesCommand::class])]
final readonly class SameNameDomain extends CircleTestDomain
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
