<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;

/**
 * A domain that gives agents images through two sources, whose answers a test sets.
 */
#[Registers(extensions: [FirstImageSource::class, SecondImageSource::class])]
final readonly class ImageSourcesDomain extends CircleTestDomain
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
