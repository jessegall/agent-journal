<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Pages;

use App\Http\Screens\Attributes\ChildAddress;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Attributes\SharedTab;
use Domain\Chat\Http\Cards\SubagentsCard;
use Domain\Chat\Http\Layouts\ChatSubagentPageLayout;
use Domain\Chat\Http\Layouts\Concerns\HasSubagentOverview;
use Domain\Chat\Http\Requests\ChatSubagentShowRequest;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One chat with a subagent of it in the panel beside it, and what it does as it works.
 */
#[TypeScript]
#[SharedTab(SubagentsCard::class)]
#[PanelComponent('components/panel/ChatSubagentPanel')]
#[ChildAddress('subagents/{record}', 'chats.subagents.show')]
#[PageRequest(ChatSubagentShowRequest::class)]
final class ChatSubagentPage extends ChatSubagentPageLayout
{
    use HasSubagentOverview;
}
