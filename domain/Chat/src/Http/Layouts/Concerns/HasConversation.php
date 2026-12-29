<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Layouts\Concerns;

use App\Engine\Options\Option;
use App\Http\Live\LateOptionalValue;
use Domain\Chat\Data\AgentMessageStateData;
use Domain\Chat\Data\AgentStartsData;
use Domain\Chat\Data\ChatAgentActivityData;
use Domain\Chat\Data\ChatAgentBarData;
use Domain\Chat\Data\ChatAgentMenuData;
use Domain\Chat\Data\ChatAgentTextData;
use Domain\Chat\Data\ChatAgentTurnData;
use Domain\Chat\Data\ChatAgentUsageData;
use Domain\Chat\Data\ChatConnectionData;
use Domain\Chat\Data\ChatConversationData;
use Domain\Chat\Data\ChatDockData;
use Domain\Chat\Data\ChatEntryChangesData;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Data\DockItemData;
use Domain\Chat\Data\MissedReplyData;
use Domain\Chat\Data\StartedAgentStateData;
use Domain\Chat\Http\Conversation;
use Inertia\LiveProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScriptType;

/**
 * What holds the conversation of one chat: the chat's own page, or a panel of another page. It holds the entries, the
 * newest of them, the agent's activity and the one mark whose dialog is open.
 */
trait HasConversation
{
    /**
     * The conversation the values are of: that of the chat the address names, unless it is given.
     */
    #[Hidden, FromContainer(Conversation::class, replaceWhenPresentInPayload: false)]
    public Conversation $shownConversation;

    #[Computed]
    public LiveProp|ChatAgentBarData $agentBar {
        get => $this->shownConversation->agentBar();
    }

    /**
     * The turn of the agent as it is now, sent with the broadcast when it changes.
     */
    #[Computed]
    public LiveProp|ChatAgentTurnData $agentTurn {
        get => $this->shownConversation->agentTurn();
    }

    /**
     * The agents that get ready for the first time or could not start; none while there is none.
     *
     * @var LiveProp|Option<AgentStartsData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.AgentStartsData::class.'>')]
    public LiveProp|Option $agentStarts {
        get => $this->shownConversation->agentStarts();
    }

    /**
     * The messages and marks of the conversation, a page at a time.
     *
     * @phpstan-var ScrollProp<ChatEntryListData>|ChatEntryListData
     */
    #[Computed]
    public ScrollProp|ChatEntryListData $entries {
        get => $this->shownConversation->entries();
    }

    /**
     * What changed among the newest of them.
     *
     * @var LiveProp|Option<ChatEntryChangesData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.ChatEntryChangesData::class.'>')]
    public LiveProp|Option $newestEntries {
        get => $this->shownConversation->newestEntries();
    }

    /**
     * The replies to the viewer that were not on the screen yet.
     *
     * @var list<MissedReplyData>
     */
    #[Computed]
    #[DataCollectionOf(MissedReplyData::class)]
    #[TypeScriptType('list<'.MissedReplyData::class.'>')]
    public LiveProp|array $missedReplies {
        get => $this->shownConversation->missedReplies();
    }

    /**
     * What the agents do that the agent of the chat writes with.
     *
     * @var list<AgentMessageStateData>
     */
    #[Computed]
    #[DataCollectionOf(AgentMessageStateData::class)]
    #[TypeScriptType('list<'.AgentMessageStateData::class.'>')]
    public LiveProp|array $agentMessageStates {
        get => $this->shownConversation->agentMessageStates();
    }

    /**
     * How the child agents are doing that the agent of the chat wrote with last.
     *
     * @var list<StartedAgentStateData>
     */
    #[Computed]
    #[DataCollectionOf(StartedAgentStateData::class)]
    #[TypeScriptType('list<'.StartedAgentStateData::class.'>')]
    public LateOptionalValue|array $childStates {
        get => $this->shownConversation->childStates();
    }

    /**
     * The agent's latest commands; each next one comes with a broadcast of them all.
     *
     * @var list<ChatAgentActivityData>
     */
    #[Computed]
    #[DataCollectionOf(ChatAgentActivityData::class)]
    #[TypeScriptType('list<'.ChatAgentActivityData::class.'>')]
    public ClosureLazy|array $agentActivity {
        get => $this->shownConversation->agentActivity();
    }

    /**
     * What the agent is thinking or answering; its next words come with each broadcast.
     *
     * @var LiveProp|Option<ChatAgentTextData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.ChatAgentTextData::class.'>')]
    public LiveProp|Option $agentText {
        get => $this->shownConversation->agentText();
    }

    /**
     * The cards docked above the message box.
     */
    #[Computed]
    public LiveProp|ChatDockData $dock {
        get => $this->shownConversation->dock();
    }

    /**
     * The older docked cards, available when opened.
     *
     * @var list<DockItemData>
     */
    #[Computed]
    #[DataCollectionOf(DockItemData::class)]
    #[TypeScriptType('list<'.DockItemData::class.'>')]
    public LateOptionalValue|array $dockOverflow {
        get => $this->shownConversation->dockOverflow();
    }

    /**
     * The menu of the chat's agent below the message box; none for a chat without an agent.
     *
     * @var LiveProp|Option<ChatAgentMenuData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.ChatAgentMenuData::class.'>')]
    public LiveProp|Option $agentMenu {
        get => $this->shownConversation->agentMenu();
    }

    /**
     * What the chat's agent has in use; none while it reports nothing.
     *
     * @var LiveProp|Option<ChatAgentUsageData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.ChatAgentUsageData::class.'>')]
    public LiveProp|Option $agentUsage {
        get => $this->shownConversation->agentUsage();
    }

    /**
     * The other place the chat is shared with; none for a chat that stands only here.
     *
     * @var LiveProp|Option<ChatConnectionData>
     */
    #[Computed]
    #[TypeScriptType(Option::class.'<'.ChatConnectionData::class.'>')]
    public LiveProp|Option $connection {
        get => $this->shownConversation->connection();
    }

    /**
     * Which chat the conversation is and its texts.
     */
    #[Computed]
    public ClosureLazy|ChatConversationData $conversation {
        get => $this->shownConversation->texts();
    }
}
