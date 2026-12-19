<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Domains\Contracts\ExtensionProvider;
use App\Engine\Domains\DependencyDeclaration;
use Override;

/**
 * A domain that gives agents images through two sources, whose answers a test sets.
 */
final readonly class ImageSourcesDomain extends CircleTestDomain implements ExtensionProvider
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function extensions(): array
    {
        return [FirstImageSource::class, SecondImageSource::class];
    }
}
