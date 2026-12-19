<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use App\Engine\Domains\Contracts\ExtensionProvider;
use App\Engine\Domains\DependencyDeclaration;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;

/**
 * A test domain that adds one script word and one trigger.
 */
final readonly class EchoWordsDomain extends CircleTestDomain implements ExtensionProvider
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    #[Override]
    public function extensions(): array
    {
        return [EchoKeyword::class, EchoMessageCreatedTrigger::class, StartsWithout::class];
    }
}
