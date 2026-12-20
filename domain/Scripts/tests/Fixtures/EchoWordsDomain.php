<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Fixtures;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;

/**
 * A test domain that adds one script word and one trigger.
 */
#[Registers(extensions: [EchoKeyword::class, EchoMessageCreatedTrigger::class, StartsWithout::class])]
final readonly class EchoWordsDomain extends CircleTestDomain
{
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }
}
