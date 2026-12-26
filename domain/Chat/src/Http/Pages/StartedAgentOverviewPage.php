<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Http\Layouts\Concerns\HasStartedAgentOverview;
use Domain\Chat\Http\Layouts\StartedAgentTabPageLayout;
use Domain\Chat\Http\Requests\StartedAgentOverviewRequest;

/**
 * The overview tab of a child agent beside its chat.
 */
#[ChildScreen('overview', 'chats.subagents.overview', 'chat.frontend.reader.started_agent_reader.overview', Icon::Home, 10)]
#[PageRequest(StartedAgentOverviewRequest::class)]
final class StartedAgentOverviewPage extends StartedAgentTabPageLayout
{
    use HasStartedAgentOverview;
}
