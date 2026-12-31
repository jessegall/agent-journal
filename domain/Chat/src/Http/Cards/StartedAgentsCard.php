<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Cards;

use App\Engine\Options\Option;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PanelListData;
use App\Http\Data\ReaderSettingData;
use App\Http\Screens\Attributes\ChildCard;
use App\Http\Screens\Attributes\PageRequest;
use App\Http\Screens\Attributes\PanelComponent;
use App\Http\Screens\Data\ChildCardBadgeData;
use Domain\Chat\Attributes\EmptyNotice;
use Domain\Chat\Events\StartedAgentAddedEvent;
use Domain\Chat\Events\StartedAgentGoneEvent;
use Domain\Chat\Http\Layouts\ChatCard;
use Domain\Chat\Http\Requests\StartedAgentsRequest;
use Domain\Chat\Http\Resolvers\StartedAgentsBadgeResolver;
use Domain\Chat\Http\Resolvers\StartedAgentsDataResolver;
use Domain\Chat\Http\Resolvers\StartedAgentSwitchResolver;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * The child agents of a chat, with those they started themselves: how many are at work on the button, and all of them
 * in the card.
 */
#[TypeScript]
#[PageRequest(StartedAgentsRequest::class)]
#[PanelComponent('components/panel/StartedAgentsPanel')]
#[ChildCard('subagents', 'chats.subagents', 'chat.pages.started_agents.label', Icon::Agents, 10)]
#[EmptyNotice('chat.pages.started_agents.empty_notice.title', 'chat.pages.started_agents.empty_notice.text')]
final class StartedAgentsCard extends ChatCard
{
    #[Hidden, FromContainer(StartedAgentsDataResolver::class)]
    public StartedAgentsDataResolver $childItems;

    #[Hidden, FromContainer(StartedAgentsBadgeResolver::class)]
    public StartedAgentsBadgeResolver $childrenBadge;

    /**
     * The child agents in the groups of their status, the newest first. A member of the chat gets each row, also a new
     * one, in a broadcast, and reads again only when one is gone.
     */
    #[Computed]
    public LiveProp|PanelListData $items {
        get => DataResolver::liveReadInRecord(
            $this->childItems->resolve(...),
            $this->itemSignals(),
            $this->chatRequest->place(),
        );
    }

    #[Hidden, FromContainer(StartedAgentSwitchResolver::class)]
    public StartedAgentSwitchResolver $switchReader;

    /**
     * The switch for starting agents, to turn it on here; none while it is on.
     *
     * @var LiveProp|Option<ReaderSettingData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.ReaderSettingData::class.'>')]
    public LiveProp|Option $startSwitch {
        get => DataResolver::liveReadWithLateEvents(
            $this->switchReader->resolve(...),
            $this->switchReader->events(...),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function badge(): ChildCardBadgeData
    {
        return $this->childrenBadge->resolve();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public static function badgeSignals(): array
    {
        return [StartedAgentAddedEvent::class, StartedAgentGoneEvent::class];
    }

    /**
     * The events after which the list is read again; whoever reads along gets no rows, so also when an agent was added.
     *
     * @return list<class-string>
     */
    private function itemSignals(): array
    {
        if ($this->chatRequest->isViewerMember()) {
            return [StartedAgentGoneEvent::class];
        }

        return self::badgeSignals();
    }
}
