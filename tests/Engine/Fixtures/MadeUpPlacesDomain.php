<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;

/**
 * A test domain that gives processes a made-up place to run.
 */
#[Registers(extensions: [MadeUpPlaceSource::class])]
final readonly class MadeUpPlacesDomain extends CircleTestDomain
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
