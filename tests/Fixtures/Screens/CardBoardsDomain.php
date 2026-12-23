<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;

/**
 * Gives the board a tab and two floating cards of one position.
 */
#[Registers(pages: [BoardNotesScreen::class, BoardVisitorsCard::class, BoardGuestsCard::class])]
final readonly class CardBoardsDomain extends CircleTestDomain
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
