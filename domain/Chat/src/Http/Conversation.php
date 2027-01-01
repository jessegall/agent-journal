<?php

declare(strict_types=1);

namespace Domain\Chat\Http;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Presence\Events\PresenceEvent;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunShownEvent;
use App\Http\Actions\ReaderActionAddress;
use App\Http\Attributes\DataResolver;
use App\Http\Data\DialogReferenceData;
use App\Http\Data\PageActionData;
use App\Http\Live\LateOptionalValue;
use App\Http\Live\LiveValueShown;
use App\Http\Pages\Contracts\PageResolver;
use Closure;
use Domain\Chat\Broadcasts\ChatAgentBarShown;
use Domain\Chat\Broadcasts\ChatAgentTextShown;
use Domain\Chat\Broadcasts\ChatAgentTurnShown;
use Domain\Chat\Broadcasts\ChatAgentUsageShown;
use Domain\Chat\Contracts\ConversationChat;
use Domain\Chat\Data\ChatActionsData;
use Domain\Chat\Data\ChatAgentMenuData;
use Domain\Chat\Data\ChatAgentTurnData;
use Domain\Chat\Data\ChatAgentUsageData;
use Domain\Chat\Data\ChatConversationData;
use Domain\Chat\Data\ChatEntryListData;
use Domain\Chat\Entries\ChatEntryPager;
use Domain\Chat\Events\DockItemEvent;
use Domain\Chat\Events\StartedAgentGoneEvent;
use Domain\Chat\Events\StartedAgentWorkEvent;
use Domain\Chat\Http\Dialogs\MarkDialog;
use Domain\Chat\Http\Menus\MessageMenu;
use Domain\Chat\Http\Resolvers\AgentStartsDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentActivityDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentBarDataResolver;
use Domain\Chat\Http\Resolvers\ChatAgentTextResolver;
use Domain\Chat\Http\Resolvers\ChatDockDataResolver;
use Domain\Chat\Http\Resolvers\ChatEntriesDataResolver;
use Domain\Chat\Http\Resolvers\MissedRepliesResolver;
use Domain\Chat\Http\Resolvers\NewestChatEntriesDataResolver;
use Domain\Chat\Http\Resolvers\StartedAgentStatesResolver;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\ChatAgentTurnReader;
use Domain\Chat\Support\ChatAgentUsageReader;
use Domain\Chat\Support\ChatComposerTops;
use Domain\Chat\Support\ChatConnections;
use Domain\Chat\Support\ChatNoticeReader;
use Domain\Chat\Support\PendingChangeReader;
use Domain\Chat\Support\RecordCardRegistry;
use Domain\Core\Agents\Contracts\AgentWaitChangeEvent;
use Domain\Core\Agents\Events\AgentChangeEvent;
use Domain\Core\Agents\Events\AgentDeletionEvent;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\Events\AgentStartEvent;
use Domain\Core\Inboxes\Commands\UpdateMessage\UpdateMessageCommand;
use Domain\Core\Inboxes\Contracts\InboxMembershipEvent;
use Domain\Core\Inboxes\Contracts\MessageLineEvent;
use Domain\Core\Inboxes\Contracts\MessageListEvent;
use Domain\Core\Inboxes\Enums\Reaction;
use Domain\Core\Inboxes\Events\InboxArchiveEvent;
use Domain\Core\Inboxes\Events\InboxEvent;
use Domain\Core\Inboxes\Events\InboxRenameEvent;
use Illuminate\Contracts\Container\Container;
use Inertia\LiveProp;
use Inertia\ScrollProp;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The conversation of one chat: every value that is shown of it, each read only when it is sent. Several can stand in one
 * request, each of a chat of its own.
 */
final class Conversation
{
    /**
     * The resolvers of this conversation, each made at its first use.
     *
     * @var array<class-string<PageResolver<mixed>>, PageResolver<mixed>>
     */
    private array $resolvers = [];

    /**
     * Whether the viewer takes part in the chat, once it was looked up.
     */
    private bool $mayWrite;

    public function __construct(
        private readonly ConversationChat $chat,
        private readonly Container $container,
        private readonly CurrentActor $current,
        private readonly ChatPolicy $policy,
        private readonly RecordCardRegistry $recordCards,
        private readonly ChatAgentUsageReader $agentUsages,
        private readonly ChatAgentTurnReader $turns,
        private readonly ChatConnections $connections,
        private readonly ChatComposerTops $composerTops,
        private readonly ChatNoticeReader $notices,
        private readonly PendingChangeReader $changes,
        private readonly UserReader $users,
        private readonly ChatEntryPager $pager,
        private readonly RecordTypeRegistry $recordTypes,
    ) {}

    /**
     * What the agent of the chat is doing.
     */
    public function agentBar(): LiveProp
    {
        return DataResolver::liveReadWithLateEvents(
            $this->valueOf(ChatAgentBarDataResolver::class),
            $this->agentBarEvents(...),
        );
    }

    /**
     * The turn of the agent as it is now, sent with the broadcast when it changes.
     */
    public function agentTurn(): LiveProp
    {
        return DataResolver::liveReadWithLateEvents($this->turnForViewer(...), $this->agentTurnEvents(...));
    }

    /**
     * The agents that get ready for the first time or could not start, read again at each step.
     */
    public function agentStarts(): LiveProp
    {
        return $this->liveRead(AgentStartsDataResolver::class, AgentStartEvent::class);
    }

    /**
     * The messages and marks of the chat, a page at a time.
     *
     * @return ScrollProp<ChatEntryListData>
     */
    public function entries(): ScrollProp
    {
        return DataResolver::scrolledReadOf(
            fn (): ChatEntryListData => $this->resolver(ChatEntriesDataResolver::class)->resolve(),
        );
    }

    /**
     * What changed among the newest entries, read again as something happens in the chat or in a record they show.
     */
    public function newestEntries(): LiveProp
    {
        return DataResolver::liveReadWithLateEvents(
            $this->valueOf(NewestChatEntriesDataResolver::class),
            fn (): array => $this->resolver(NewestChatEntriesDataResolver::class)->reloadEvents(),
        );
    }

    /**
     * The replies to the viewer that were not on the screen yet, read again as a user writes, changes or deletes a message.
     * One of an agent comes with its message, and that the viewer read one comes in a broadcast of its own.
     */
    public function missedReplies(): LiveProp
    {
        return $this->liveRead(MissedRepliesResolver::class, MessageLineEvent::class);
    }

    /**
     * How the child agents are doing that the agent of the chat wrote with last. The entries hold that of each they show, so
     * it is read only once something changed.
     */
    public function childStates(): LateOptionalValue
    {
        return DataResolver::optionalReadWithLateEvents(
            $this->valueOf(StartedAgentStatesResolver::class),
            $this->childStateEvents(...),
        );
    }

    /**
     * The agent's latest commands.
     */
    public function agentActivity(): ClosureLazy
    {
        return Lazy::closure($this->valueOf(ChatAgentActivityDataResolver::class));
    }

    /**
     * What the agent is thinking or answering, read again as its turn starts and ends.
     */
    public function agentText(): LiveProp
    {
        return DataResolver::liveReadWithLateEvents(
            $this->valueOf(ChatAgentTextResolver::class),
            fn (): array => $this->eventsFor(ChatAgentTextShown::class, DriverRunShownEvent::class),
        );
    }

    /**
     * The cards docked above the message box, read again when a card is docked, pinned or closed, or its record changes.
     */
    public function dock(): LiveProp
    {
        return DataResolver::liveReadWithLateEvents(
            $this->valueOf(ChatDockDataResolver::class),
            $this->dockEvents(...),
        );
    }

    /**
     * The older cards when the viewer opens them in the dock.
     */
    public function dockOverflow(): LateOptionalValue
    {
        return DataResolver::optionalReadWithLateEvents(
            fn (): array => $this->docks()->overflow(),
            $this->dockEvents(...),
        );
    }

    /**
     * The menu of the chat's agent, read again when the agent or the chat's members change, and after the groups.
     *
     * @param  class-string  ...$groups
     * @return LiveProp
     */
    public function agentMenu(string ...$groups): LiveProp
    {
        return DataResolver::liveReadWithLateEvents($this->agentMenuOf(...), fn (): array => [
            ...$this->agentMenuEvents(),
            ...array_map(DataResolver::broadcastNameOf(...), array_values($groups)),
        ]);
    }

    /**
     * What the chat's agent has in use, sent with each broadcast of it.
     */
    public function agentUsage(): LiveProp
    {
        return DataResolver::liveReadWithLateEvents($this->agentUsageOf(...), $this->agentUsageEvents(...));
    }

    /**
     * The other place the chat is shared with, read again as the line to it changes.
     */
    public function connection(): LiveProp
    {
        return DataResolver::liveReadWithLateEvents(
            fn (): Option => $this->connections->connectionOf($this->chat->recordId()),
            fn (): array => DataResolver::broadcastNamesAt(
                $this->connections->eventsOf($this->chat->recordId()),
                [$this->chat->place()],
            ),
        );
    }

    /**
     * What stands above the message box, such as who may read along.
     */
    public function composerTop(): LiveProp
    {
        return DataResolver::liveReadWithLateEvents(
            fn (): array => $this->composerTops->of($this->chat->recordId()),
            fn (): array => DataResolver::broadcastNamesAt($this->composerTops->events(), [$this->chat->place()]),
        );
    }

    /**
     * Which chat the conversation is, and its texts, read again as it is renamed or goes in the archive or out of it.
     */
    public function texts(): LiveProp
    {
        return DataResolver::liveReadWithLateEvents(
            $this->textsOf(...),
            fn (): array => DataResolver::broadcastNamesAt(
                [InboxArchiveEvent::class, InboxRenameEvent::class],
                [$this->chat->place()],
            ),
        );
    }

    /**
     * The value of a resolver, read again whenever one of the event groups changes in this chat.
     *
     * @param  class-string<PageResolver<mixed>>  $resolver
     * @param  class-string  ...$reloadSignals
     * @return LiveProp
     */
    private function liveRead(string $resolver, string ...$reloadSignals): LiveProp
    {
        $read = $this->valueOf($resolver);

        return DataResolver::liveReadInRecord($read, array_values($reloadSignals), $this->chat->place());
    }

    /**
     * Reads the value of a resolver, which is made only then: most requests to a chat name one value of many.
     *
     * @param  class-string<PageResolver<mixed>>  $resolver
     * @return Closure(): mixed
     */
    private function valueOf(string $resolver): Closure
    {
        return fn (): mixed => $this->resolver($resolver)->resolve();
    }

    /**
     * The resolver of this conversation, made for its chat; all of them read its entries through one pager.
     *
     * @template TResolver of PageResolver<mixed>
     *
     * @param  class-string<TResolver>  $class
     * @return TResolver
     */
    private function resolver(string $class): PageResolver
    {
        /**
         * @var TResolver
         */
        return $this->resolvers[$class] ??= $this->container->make($class, [
            'chat' => $this->chat,
            'pager' => $this->pager,
        ]);
    }

    /**
     * The resolver of what the chat's agent does, shared by its bar, its menu and their events.
     */
    private function agentBars(): ChatAgentBarDataResolver
    {
        return $this->resolver(ChatAgentBarDataResolver::class);
    }

    /**
     * The resolver of the docked cards, shared by the cards and their events.
     */
    private function docks(): ChatDockDataResolver
    {
        return $this->resolver(ChatDockDataResolver::class);
    }

    /**
     * Builds the menu of the chat's agent, or none for a chat without an agent.
     *
     * @return Option<ChatAgentMenuData>
     */
    private function agentMenuOf(): Option
    {
        // Someone who reads along has nothing to choose for the agent.
        if (! $this->mayWrite()) {
            return new None();
        }

        return $this->agentBars()->menu();
    }

    /**
     * Whether the viewer takes part in the chat, looked up once for the page.
     */
    private function mayWrite(): bool
    {
        return $this->mayWrite ??= $this->policy->write($this->chat->recordId());
    }

    /**
     * What the chat's agent has in use; none for someone who reads along, or for a chat without an agent.
     *
     * @return Option<ChatAgentUsageData>
     */
    private function agentUsageOf(): Option
    {
        return $this->agentBars()->agentInChat()
            ->filter($this->mayWrite(...))
            ->flatMap($this->agentUsages->usageOf(...));
    }

    /**
     * The usage payload, and the signals of another agent in the chat or another account of the agent.
     *
     * @return list<string>
     */
    private function agentUsageEvents(): array
    {
        return [
            '.'.ChatAgentUsageShown::nameAt($this->chat->runSubject()),
            DataResolver::broadcastNameAt(InboxEvent::class, $this->chat->place()),
            ...$this->agentEvents(AgentEvent::class),
        ];
    }

    /**
     * Changes to this dock and to the records it displays.
     *
     * @return list<string>
     */
    private function dockEvents(): array
    {
        $dock = DataResolver::broadcastNameAt(DockItemEvent::class, $this->chat->place());

        return [$dock, ...$this->recordCards->eventsOf($this->namedRecords($this->docks()->dockedRecords()))];
    }

    /**
     * Those of the records whose name the viewer may be given.
     *
     * @param  list<RecordReference>  $records
     * @return list<RecordReference>
     */
    private function namedRecords(array $records): array
    {

        $closed = $this->current->acting()
            ->map(fn (Actor $viewer): array => $this->recordTypes->closedTo($viewer, $records))
            ->getOrElse([]);

        $closedTexts = array_map(static fn (RecordReference $record): string => $record->toText(), $closed);

        return array_values(array_filter(
            $records,
            static fn (RecordReference $record): bool => ! in_array($record->toText(), $closedTexts, true),
        ));
    }

    /**
     * Changes to the bar's resting status and the agent's details, and the broadcast that brings a member of the chat the
     * bar as a turn ends.
     *
     * @return list<string>
     */
    private function agentBarEvents(): array
    {
        $ofChat = [InboxEvent::class, MessageListEvent::class, AgentStartEvent::class];
        $ofAgent = [AgentEvent::class, AgentWaitChangeEvent::class, PresenceEvent::class];

        return [
            '.'.ChatAgentBarShown::nameAt($this->chat->runSubject()),
            ...DataResolver::broadcastNamesAt($ofChat, [$this->chat->place()]),
            ...$this->agentEvents(...$ofAgent),
            // Once the agent is deleted the chat names none, so its own events are not listened for any more.
            DataResolver::broadcastNameOf(AgentDeletionEvent::class),
            ...$this->notices->reloadEventsOf([$this->chat->recordId()]),
            ...$this->changes->reloadEventsOf($this->chat->recordId()),
        ];
    }

    /**
     * The turn that runs for the chat; without its tools for whoever reads along, as no broadcast brings them those.
     */
    private function turnForViewer(): ChatAgentTurnData
    {
        $turn = $this->turns->turnIn($this->chat->recordId());

        if ($this->isViewerMember()) {
            return $turn;
        }

        return $turn->withoutTools();
    }

    /**
     * The events after which the turn is another one.
     *
     * @return list<string>
     */
    private function agentTurnEvents(): array
    {
        return $this->eventsFor(ChatAgentTurnShown::class, DriverRunShownEvent::class, AgentStartEvent::class);
    }

    /**
     * The broadcast that brings a member of the chat the new value itself; for whoever reads along, who gets none of those,
     * the event groups after which the value is read again.
     *
     * @param  class-string<LiveValueShown>  $broadcast
     * @param  class-string  ...$groups
     * @return list<string>
     */
    private function eventsFor(string $broadcast, string ...$groups): array
    {
        if ($this->isViewerMember()) {
            return ['.'.$broadcast::nameAt($this->chat->runSubject())];
        }

        return DataResolver::broadcastNamesAt(array_values($groups), [$this->chat->place()]);
    }

    /**
     * A member of the chat gets how a child agent does in a broadcast, and reads again only when one is gone; whoever
     * reads along gets none of those, and reads again after each change.
     *
     * @return list<string>
     */
    private function childStateEvents(): array
    {
        $group = $this->isViewerMember() ? StartedAgentGoneEvent::class : StartedAgentWorkEvent::class;

        return DataResolver::broadcastNamesAt([$group], [$this->chat->place()]);
    }

    /**
     * Whether the viewer is in the chat, rather than reading along.
     */
    private function isViewerMember(): bool
    {
        $viewerId = $this->current->actor()->actorId();

        return in_array($viewerId, $this->chat->record()->memberActorIds(), true);
    }

    /**
     * The menu of the agent changes with the agent itself and with who is in the chat, and not with its work. It goes by
     * the members of the chat that are no users, as a deleted agent is no longer found there while its actor stays.
     *
     * @return list<string>
     */
    private function agentMenuEvents(): array
    {
        $memberIds = $this->chat->record()->memberActorIds();
        $userIds = array_map(static fn (Actor $user): string => $user->actorId(), $this->users->among($memberIds));
        $agents = array_map(RecordReference::toActor(...), array_values(array_diff($memberIds, $userIds)));

        return [
            DataResolver::broadcastNameAt(InboxMembershipEvent::class, $this->chat->place()),
            ...DataResolver::broadcastNamesAt([AgentChangeEvent::class], $agents),
        ];
    }

    /**
     * The event groups as they happen to the agent of the chat; none in a chat without one.
     *
     * @param  class-string  ...$groups
     * @return list<string>
     */
    private function agentEvents(string ...$groups): array
    {
        $events = [];

        foreach ($this->agentBars()->agentInChat() as $agent) {
            $actor = RecordReference::toActor($agent->actorId);
            $events = DataResolver::broadcastNamesAt(array_values($groups), [$actor]);
        }

        return $events;
    }

    /**
     * Builds which chat the conversation is, and its texts.
     */
    private function textsOf(): ChatConversationData
    {
        $inbox = $this->chat->record();
        $mayWrite = $this->mayWrite();

        $changeHref = ReaderActionAddress::of(UpdateMessageCommand::class, $inbox->id, ReaderActionAddress::QUIET);

        return ChatConversationData::builder()
            ->key($inbox->id)
            ->title($inbox->label)
            ->reactions(array_column(Reaction::cases(), 'value'))
            ->messageControls(MessageMenu::controls($mayWrite))
            ->emptyText(__('chat.conversation.empty_text'))
            ->composerPlaceholder(__('chat.conversation.composer_placeholder'))
            ->sendLabel(__('chat.conversation.send_label'))
            ->markDialog(DialogReferenceData::to(MarkDialog::class))
            ->changeMessageHref($changeHref)
            ->mayWrite($mayWrite)
            ->unarchive(Option::when(
                $mayWrite && $inbox->isArchived && $inbox->isListed(),
                static fn (): PageActionData => ChatActionsData::archivingOf($inbox),
            ))
            ->build();
    }
}
