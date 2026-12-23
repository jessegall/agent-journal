<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Cards;

use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PanelListData;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Http\Layouts\ChatCard;
use Domain\Chat\Http\Requests\ChatSubagentsRequest;
use Domain\Chat\Http\Resolvers\ChatSubagentsDataResolver;
use Domain\Chat\Http\Resolvers\SubagentsBadgeResolver;
use Domain\Chat\Support\SubagentReloadSignals;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The subagents of a chat, with those they started themselves: how many are at work on the button, and all of them in
 * the card.
 */
#[TypeScript]
#[PanelComponent('components/panel/ChatSubagentsPanel')]
#[ChildCard('subagents', 'chats.subagents', 'chat.pages.subagents.label', Icon::Agents, 10)]
#[EmptyNotice('chat.pages.subagents.empty_notice.title', 'chat.pages.subagents.empty_notice.text')]
#[PageRequest(ChatSubagentsRequest::class)]
final class SubagentsCard extends ChatCard
{
    #[Hidden, FromContainer(ChatSubagentsDataResolver::class)]
    public ChatSubagentsDataResolver $subagentItems;

    #[Hidden, FromContainer(SubagentsBadgeResolver::class)]
    public SubagentsBadgeResolver $subagentsBadge;

    #[Hidden, FromContainer(SubagentReloadSignals::class)]
    public SubagentReloadSignals $subagentSignals;

    /**
     * The subagents in the groups of their status, the newest first.
     */
    #[Computed]
    public LiveProp|PanelListData $items {
        get => DataResolver::liveReadAt(
            $this->subagentItems->resolve(...),
            $this->subagentSignals->ofStatus(),
            $this->chatRequest->place(),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function badge(): ChildCardBadgeData
    {
        return $this->subagentsBadge->resolve();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function badgeSignals(): array
    {
        return $this->subagentSignals->ofStatus();
    }
}
