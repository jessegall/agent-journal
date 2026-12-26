<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Http\Screens\Attributes\ParentPage;
use Domain\Chat\Http\Pages\StartedAgentPage;
use Override;

/**
 * A tab with an address below the child agent it shows.
 */
#[ParentPage(StartedAgentPage::class)]
abstract class StartedAgentTabPageLayout extends StartedAgentPageLayout
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    final protected function tabPage(): string
    {
        return static::class;
    }
}
