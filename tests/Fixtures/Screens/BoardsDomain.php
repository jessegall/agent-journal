<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;

/**
 * Gives the board two child screens of one position.
 */
#[Registers(pages: [BoardTasksScreen::class, BoardNotesScreen::class])]
final readonly class BoardsDomain extends CircleTestDomain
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
