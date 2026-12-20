<?php

declare(strict_types=1);

namespace Domain\Chat\Tests\Fixtures;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\DependencyDeclaration;
use Override;
use Tests\Engine\Fixtures\CircleTestDomain;

/**
 * A test domain that adds a panel beside a chat.
 */
#[Registers(pages: [NotesPanelPage::class])]
final readonly class NotesPanelDomain extends CircleTestDomain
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
