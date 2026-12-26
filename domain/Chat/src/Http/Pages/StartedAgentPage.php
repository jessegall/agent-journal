<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\Http\Cards\StartedAgentsCard;
use Domain\Chat\Http\Layouts\Concerns\HasStartedAgentOverview;
use Domain\Chat\Http\Layouts\StartedAgentPageLayout;
use Domain\Chat\Http\Requests\StartedAgentShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a child agent of it in the panel beside it, and what it does as it works.
 */
#[TypeScript]
#[SharedTab(StartedAgentsCard::class)]
#[PanelComponent('components/panel/StartedAgentPanel')]
#[ChildAddress('subagents/{record}', 'chats.subagents.show')]
#[PageRequest(StartedAgentShowRequest::class)]
final class StartedAgentPage extends StartedAgentPageLayout
{
    use HasStartedAgentOverview;
}
