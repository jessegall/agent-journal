<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Enums\Icon;
use App\Http\Screens\Attributes\ChildScreen;
use App\Http\Screens\Attributes\PageRequest;
use Domain\Chat\Http\Layouts\ChatSubagentTabPageLayout;
use Domain\Chat\Http\Layouts\Concerns\HasSubagentOverview;
use Domain\Chat\Http\Requests\ChatSubagentOverviewRequest;

/**
 * The overview tab of a subagent beside its chat.
 */
#[ChildScreen('overview', 'chats.subagents.overview', 'chat.frontend.reader.subagent_reader.overview', Icon::Home, 10)]
#[PageRequest(ChatSubagentOverviewRequest::class)]
final class ChatSubagentOverviewPage extends ChatSubagentTabPageLayout
{
    use HasSubagentOverview;
}
