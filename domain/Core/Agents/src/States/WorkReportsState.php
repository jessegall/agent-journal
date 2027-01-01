<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\HookCall;
use App\Engine\Drivers\JournalTool;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\Sessions\Dto\TurnReply;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolTextSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\HookRoom;
use App\Engine\States\OnDelivery;
use App\Engine\States\StateResponse;
use App\Engine\Triggers\Events\WordsShown;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Contracts\RequiredGoals;
use Domain\Core\Agents\Dto\RequiredGoalItem;
use Domain\Core\Agents\Enums\RequiredAction;
use Domain\Core\Agents\Events\RequiredGoalsChanged;
use Domain\Core\Agents\Messages\MessageRoom;
use Domain\Core\Agents\Messages\RequiredGoalWriter;
use Domain\Core\Agents\Messages\ShownWordsReader;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Agents\States\Concerns\ForgetsReadMessages;
use Domain\Core\Agents\States\Concerns\RefusesStopForRequiredGoal;
use Domain\Core\Agents\States\Contracts\RequiredGoal;
use Domain\Core\Agents\Support\OutsideHoldReader;
use Domain\Core\Agents\Support\WalkedAgentReader;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Generator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Override;

/**
 * Keeps the answers a parent's journal child agents wrote in their assignment inboxes and quotes them to the parent in
 * a turn about the subject it started them in, at most 25 a hook, marking each read as it is quoted.
 */
#[State(Actor::class, 'agents.work_reports', uniqueBy: new Some(['subject']))]
final class WorkReportsState extends ActorState implements RequiredGoal, ToolTextSource
{
    use ForgetsLeftInboxes;
    use ForgetsReadMessages;
    use RefusesStopForRequiredGoal;

    /**
     * How many messages one hook brings at most.
     */
    private const int MESSAGE_LIMIT = 100;

    /**
     * What stands between the messages of one text, in its key.
     */
    private const string KEY_SEPARATOR = '+';

    /**
     * The tool of the journal that reads one message whole.
     */
    private const string READ_MESSAGE_TOOL = 'messages_read';

    /**
     * The subject the parent started the child agents in.
     */
    public string $subject;

    /**
     * The inbox of each answer not quoted yet, by the answer's id, oldest first.
     *
     * @var array<string, string>
     */
    public array $replies = [];

    /**
     * The inbox of each report the agent was shown only the start of, by the report's id.
     *
     * @var array<string, string>
     */
    public array $clipped = [];

    /**
     * The reports that came while the agent was in a turn, by their ids.
     *
     * @var list<string>
     */
    public array $counted = [];

    public function __construct(
        private readonly WalkedAgentReader $walked,
        private readonly InboxesApi $inboxes,
        private readonly ActorResolver $actors,
        private readonly ShownWordsReader $shownWords,
        private readonly RequiredGoals $required,
        private readonly RequiredGoalWriter $writer,
        private readonly OutsideHoldReader $holds,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function requiredGoals(Option $stop = new None()): array
    {
        // Reports held back while words from outside hold the agent are nothing to hold it to.
        if ($this->holds->keepsNews($this->actorId)) {
            return [];
        }

        $items = [];

        foreach ($this->clippedMessages() as $message) {
            $items[] = $this->dutyOf($message);
        }

        if ($this->replies === []) {
            return $items;
        }

        // Words a child agent writes on the way are no report, so nothing holds the agent to them.
        foreach ($this->messagesOf($this->page()) as $message) {
            if (self::isAnswer($message) || self::isQuestion($message)) {
                $items[] = $this->dutyOf($message);
            }
        }

        return $items;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->replies = [...$this->replies, ...$incoming->replies];
            $this->counted = array_values(array_unique([...$this->counted, ...$incoming->counted]));
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->replies === [] && $this->clipped === [];
    }

    /**
     * Quotes the answers with the next tool of a turn about the subject, each named by the messages in it.
     *
     * @param  ToolCaller  $caller
     * @return Generator<mixed, ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): Generator
    {
        if (! $this->isTurnOfSubject() || $this->holds->keepsNews($this->actorId)) {
            return;
        }

        foreach ($this->quotesOf($this->messagesOf($this->page())) as $key => $quote) {
            yield ToolRuleData::text($key, $quote);
        }
    }

    /**
     * {@inheritDoc}
     *
     * @return list<ReadShownMessagesCommand|WordsShown>
     */
    #[Override]
    public function releaseTexts(array $keys): array
    {
        return $this->readingOf(self::versionsIn($keys));
    }

    // ----------[ Hooks ]----------

    /**
     * Quotes the answers with the prompt of a turn about the subject.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        if (! $this->holds->keepsNews($this->actorId) && ! $this->holds->isWithOutsideWords($this->actorId, $call)) {
            yield from $this->quotes($call->room);
        }
    }

    /**
     * Lets go of answers that were deleted or read elsewhere, which are quoted no more.
     *
     * @param  HookCall  $call
     * @return list<never>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        if ($this->isTurnOfSubject()) {
            $page = $this->page();

            $this->forgetGone($page, $this->messagesOf($page));
        }

        return [];
    }

    /**
     * Keeps the agent working while a report it has to read leads.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|OnDelivery>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        if ($this->isFinished()) {
            return;
        }

        foreach ($this->required->atStop($this->actorId, $call)->items as $lead) {
            if ($this->holdsReport($lead->messageId)) {
                yield from $this->refuseStopFor(
                    $this->required,
                    $this->writer,
                    $lead->inboxId,
                    $lead->messageId,
                    $call,
                );
            }

            return;
        }
    }

    /**
     * Lets go of a report the agent was shown in part once it read the whole of it.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, RequiredGoalsChanged>
     */
    #[Hook(HookType::ToolFinished)]
    public function onToolFinished(HookCall $call): Generator
    {
        if ($this->clipped === [] || $call->isFailedTool || ! self::isReadOfMessage($call)) {
            return;
        }

        $unread = array_filter(
            $this->clipped,
            static fn (string $messageId): bool => ! $call->isGivenAs('message', $messageId),
            ARRAY_FILTER_USE_KEY,
        );

        if (count($unread) === count($this->clipped)) {
            return;
        }

        $this->clipped = $unread;

        yield new RequiredGoalsChanged($this->actorId);
    }

    // ----------[ Internals ]----------

    /**
     * What the agent owes about the report: to read it, and to answer it when its writer asks that.
     */
    private function dutyOf(MessageContract $message): RequiredGoalItem
    {
        $action = $message->requestsAnswer ? RequiredAction::ReadAndAnswer : RequiredAction::Read;

        $isCounted = in_array($message->id, $this->counted, true);

        return new RequiredGoalItem($message->inboxId, $message->id, $action, isCounted: $isCounted);
    }

    /**
     * Whether the agent still has to read the report.
     */
    private function holdsReport(string $messageId): bool
    {
        return isset($this->replies[$messageId]) || isset($this->clipped[$messageId]);
    }

    /**
     * The reports shown in part that are still there.
     *
     * @return Collection<string, covariant MessageContract>
     */
    private function clippedMessages(): Collection
    {
        if ($this->clipped === []) {
            return new Collection();
        }

        $messageIds = array_map(strval(...), array_keys($this->clipped));

        return $this->inboxes->findMessages(MessageFilters::all()->only($messageIds));
    }

    /**
     * Keeps each report and question of those shown that was too long to be shown whole.
     *
     * @param  list<string>  $messageIds
     */
    private function keepClipped(array $messageIds): void
    {
        $room = new MessageRoom();

        foreach ($this->inboxes->findMessages(MessageFilters::all()->only($messageIds)) as $message) {
            $isReport = self::isAnswer($message) || self::isQuestion($message);

            if ($isReport && ! $room->isShownWhole($message)) {
                $this->clipped[$message->id] = $message->inboxId;
            }
        }
    }

    /**
     * Whether the call is of the tool that reads one message whole.
     */
    private static function isReadOfMessage(HookCall $call): bool
    {
        return $call->toolName
            ->filter(JournalTool::isNamed(...))
            ->filter(static fn (string $name): bool => JournalTool::nameOf($name) === self::READ_MESSAGE_TOOL)
            ->isDefined();
    }

    /**
     * The oldest answers quoted, while the agent's turn is about the subject; let go and marked read once the agent is
     * shown them, as a refused tool shows only its refusal.
     *
     * @param  HookRoom  $room
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    private function quotes(HookRoom $room): Generator
    {
        if (! $this->isTurnOfSubject()) {
            return;
        }

        $page = $this->page();
        $messages = $this->messagesOf($page);
        $quotes = $room->fitting($this->quotesOf($messages));

        foreach ($quotes as $quote) {
            yield new ContextLine($quote);
        }

        $this->forgetGone($page, $messages);

        $versions = self::versionsIn(array_keys($quotes));

        yield new OnDelivery(fn (): array => $this->readingOf($versions));
    }

    /**
     * What the agent reads of the messages, each text by the messages in it: every answer whole, and of what a child
     * agent wrote on the way only the last. An answer that is there takes the place of the words before it.
     *
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return array<string, string>
     */
    private function quotesOf(Collection $messages): array
    {
        $writerIds = $messages->pluck('actorId')->unique()->values()->all();
        $writers = Agent::query()->forActorIds($writerIds)->get()->keyBy('actor_id');

        $quotes = [];

        foreach ($messages->groupBy('inboxId') as $ofInbox) {
            foreach (self::toldTogether($ofInbox) as $told) {
                $writer = Option::fromValue($writers->get($told[0]->actorId));

                $warnings = $this->holds->warningsOf($told[0]->actorId);
                $quote = self::quoteOf($told, $writer);

                $quotes[self::keyOf($told)] = implode("\n", [...$warnings, $quote]);
            }
        }

        return $quotes;
    }

    /**
     * The messages of one inbox in groups that are told as one: those up to an answer, and the words after the last
     * answer. A question stands alone, as its writer waits for the answer to it.
     *
     * @param  Collection<int, covariant MessageContract>  $messages  oldest first
     * @return list<non-empty-list<MessageContract>>
     */
    private static function toldTogether(Collection $messages): array
    {
        $groups = [];
        $open = [];

        foreach ($messages as $message) {
            if (self::isQuestion($message)) {
                $groups[] = [$message];

                continue;
            }

            $open[] = $message;

            if (self::isAnswer($message)) {
                $groups[] = $open;

                $open = [];
            }
        }

        if ($open !== []) {
            $groups[] = $open;
        }

        return $groups;
    }

    /**
     * Whether the message is the answer of a child agent; any other is what it wrote on the way.
     */
    private static function isAnswer(MessageContract $message): bool
    {
        return $message->repliesToMessageId->isDefined();
    }

    /**
     * Whether the child agent asks something with the message and waits for the answer.
     */
    private static function isQuestion(MessageContract $message): bool
    {
        return $message->requestsAnswer && ! self::isAnswer($message);
    }

    /**
     * The name of a text: the id of each message in it, with its version.
     *
     * @param  non-empty-list<MessageContract>  $told
     * @return string
     */
    private static function keyOf(array $told): string
    {
        $names = array_map(static fn (MessageContract $message): string => "{$message->id}@{$message->version}", $told);

        return implode(self::KEY_SEPARATOR, $names);
    }

    /**
     * The version of each message in the texts, by its id.
     *
     * @param  list<string>  $keys
     * @return array<string, int>
     */
    private static function versionsIn(array $keys): array
    {
        $versions = [];

        foreach ($keys as $key) {
            foreach (explode(self::KEY_SEPARATOR, $key) as $name) {
                $versions[Str::before($name, '@')] = (int) Str::after($name, '@');
            }
        }

        return $versions;
    }

    /**
     * The oldest answers that go along at once.
     *
     * @return array<string, string>
     */
    private function page(): array
    {
        return array_slice($this->replies, 0, self::MESSAGE_LIMIT, true);
    }

    /**
     * Whether the running turn of the agent is about the subject.
     */
    private function isTurnOfSubject(): bool
    {
        return $this->walked->openRunOf($this->actorId)
            ->filter($this->isForSubject(...))
            ->isDefined();
    }

    /**
     * Lets go of the answers of the page that were deleted or read already.
     *
     * @param  array<string, string>  $page
     * @param  Collection<string, covariant MessageContract>  $messages
     */
    private function forgetGone(array $page, Collection $messages): void
    {
        $this->replies = array_diff_key($this->replies, array_diff_key($page, $messages->all()));
    }

    /**
     * Reads each message quoted, which lets go of it too; one that changed since it was quoted stays, to be quoted again.
     *
     * @param  array<string, int>  $versions  the version that was quoted, by the id of the message
     * @return list<ReadShownMessagesCommand|WordsShown>
     */
    private function readingOf(array $versions): array
    {
        $read = array_intersect_key($versions, $this->replies);

        if ($read === []) {
            return [];
        }

        $inboxIds = array_values(array_unique(array_intersect_key($this->replies, $read)));

        $messageIds = array_map(strval(...), array_keys($read));

        $this->keepClipped($messageIds);

        $room = new Some(new MessageRoom());

        return [
            ...$this->shownWords->shownTo($this->actorId, $messageIds, $room),
            new ReadShownMessagesCommand($inboxIds, $read),
        ];
    }

    /**
     * The answers of the page in the order they were written, without the ones deleted since and the ones the parent
     * read before they were noted here. Looking them up opens nothing: the parent has read them once it was given them.
     *
     * @param  array<string, string>  $page
     * @return Collection<string, covariant MessageContract>
     */
    private function messagesOf(array $page): Collection
    {
        $messageIds = array_map(strval(...), array_keys($page));
        $filters = MessageFilters::all()->only($messageIds)->unreadBy($this->actors->actorOf($this->actorId));

        // A lone word that says there is nothing to add is no news to whoever gave the work.
        return $this->inboxes->findMessages($filters)
            ->reject(static fn (MessageContract $message): bool => TurnReply::saysNothingNew($message->body));
    }

    /**
     * What the parent reads of the messages: the last one whole, with which child agent wrote it, when that is still there,
     * and where. Of words on the way it reads how many there are too.
     *
     * @param  non-empty-list<MessageContract>  $told
     * @param  Option<Agent>  $writer
     * @return string
     */
    private static function quoteOf(array $told, Option $writer = new None()): string
    {
        $last = array_last($told);

        $values = [
            'inbox' => $last->inboxId,
            'message' => $last->id,
            'count' => count($told),
            'body' => new MessageRoom()->wordsOf($last),
        ];

        [$text, $unnamedText] = match (true) {
            self::isAnswer($last) => [
                'agents.prompts.started_agent_answer',
                'agents.prompts.unnamed_started_agent_answer',
            ],
            self::isQuestion($last) => [
                'agents.prompts.started_agent_question',
                'agents.prompts.unnamed_started_agent_question',
            ],
            default => ['agents.prompts.started_agent_words', 'agents.prompts.unnamed_started_agent_words'],
        };

        foreach ($writer as $agent) {
            $isFinalWord = self::isAnswer($last) || self::isQuestion($last);

            return trans_choice($text, $values['count'], [
                'name' => $isFinalWord ? $agent->familyLabel() : $agent->name,
                ...$values,
            ]);
        }

        return trans_choice($unnamedText, $values['count'], $values);
    }

    /**
     * Whether the run is about the subject the child agents were started in.
     */
    private function isForSubject(DriverRunContract $run): bool
    {
        return $run->subject === $this->subject;
    }

    /**
     * Lets go of the answer of a message the agent read.
     */
    private function forgetMessage(string $messageId): void
    {
        unset($this->replies[$messageId]);
    }

    /**
     * Lets go of the answers in an inbox the agent is no longer in.
     */
    private function forgetInbox(string $inboxId): void
    {
        $this->clipped = array_filter(
            $this->clipped,
            static fn (string $clippedInboxId): bool => $clippedInboxId !== $inboxId,
        );

        $this->replies = array_filter(
            $this->replies,
            static fn (string $replyInboxId): bool => $replyInboxId !== $inboxId,
        );
    }
}
