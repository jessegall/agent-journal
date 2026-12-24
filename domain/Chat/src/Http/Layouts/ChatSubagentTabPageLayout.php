<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts;

use App\Http\Screens\Attributes\ParentPage;
use Domain\Chat\Http\Pages\ChatSubagentPage;
use Override;

/**
 * A tab with an address below the subagent it shows.
 */
#[ParentPage(ChatSubagentPage::class)]
abstract class ChatSubagentTabPageLayout extends ChatSubagentPageLayout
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
