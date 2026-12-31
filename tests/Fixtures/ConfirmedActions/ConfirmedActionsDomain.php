<?php

declare(strict_types=1);

namespace Tests\Fixtures\ConfirmedActions;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;
use Tests\Fixtures\ConfirmedActions\Commands\ClearShelf\ClearShelfCommand;

/**
 * A made-up domain whose shelf is only cleared with the password, asked for in each of the ways there are.
 */
#[Registers(commands: [ClearShelfCommand::class])]
final readonly class ConfirmedActionsDomain extends CircleTestDomain
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [__DIR__.'/routes.php'];
    }
}
