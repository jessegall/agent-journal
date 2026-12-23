<?php

declare(strict_types=1);

namespace Tests\Fixtures\Screens;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;

/**
 * Gives the board two floating cards of one key.
 */
#[Registers(pages: [BoardVisitorsCard::class, BoardOtherVisitorsCard::class])]
final readonly class TwinCardBoardsDomain extends CircleTestDomain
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
