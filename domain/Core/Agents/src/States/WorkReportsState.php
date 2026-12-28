<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Sessions\Contracts\DriverRunContract;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Contracts\ToolTextSource;
use App\Engine\States\Data\ToolRuleData;
use App\Engine\States\Dto\ToolCaller;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Messages\HookRoom;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Agents\States\Concerns\ForgetsReadMessages;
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
final class WorkReportsState extends ActorState implements ToolTextSource
{
    use ForgetsLeftInboxes;
    use ForgetsReadMessages;

    /**
     * The most answers one hook quotes.
     */
    private const int QUOTE_LIMIT = 25;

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

    public function __construct(
        private readonly WalkedAgentReader $walked,
        private readonly InboxesApi $inboxes,
        private readonly ActorResolver $actors,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->replies = [...$this->replies, ...$incoming->replies];
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->replies === [];
    }

    /**
     * Quotes the answers with the next tool of a turn about the subject, each named by its id and version.
     *
     * @param  ToolCaller  $caller
     * @return Generator<mixed, ToolRuleData>
     */
    #[Override]
    public function toolRules(ToolCaller $caller): Generator
    {
        if (! $this->isTurnOfSubject()) {
            return;
        }

        $messages = $this->messagesOf($this->page());

        foreach ($this->quotesOf($messages) as $messageId => $quote) {
            yield ToolRuleData::text("{$messageId}@{$messages[$messageId]->version}", $quote);
        }
    }

    /**
     * {@inheritDoc}
     *
     * @return list<ReadShownMessagesCommand>
     */
    #[Override]
    public function releaseTexts(array $keys): array
    {
        $versions = [];

        foreach ($keys as $key) {
            $versions[Str::before($key, '@')] = (int) Str::after($key, '@');
        }

        return $this->readingOf($versions);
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
        yield from $this->quotes();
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

    // ----------[ Internals ]----------

    /**
     * The oldest answers quoted, while the agent's turn is about the subject; let go and marked read once the agent is
     * shown them, as a refused tool shows only its refusal.
     *
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    private function quotes(): Generator
    {
        if (! $this->isTurnOfSubject()) {
            return;
        }

        $page = $this->page();
        $messages = $this->messagesOf($page);
        $quotes = new HookRoom()->fitting($this->quotesOf($messages));

        foreach ($quotes as $quote) {
            yield new ContextLine($quote);
        }

        $this->forgetGone($page, $messages);

        $versions = array_intersect_key($messages->pluck('version', 'id')->all(), $quotes);

        yield new OnDelivery(fn (): array => $this->readingOf($versions));
    }

    /**
     * What the agent reads of each message, by its id.
     *
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return array<string, string>
     */
    private function quotesOf(Collection $messages): array
    {
        $writerIds = $messages->pluck('actorId')->values()->all();
        $writers = Agent::query()->forActorIds($writerIds)->get()->keyBy('actor_id');

        $quotes = [];

        foreach ($messages as $messageId => $message) {
            $writer = Option::fromValue($writers->get($message->actorId));

            $quotes[$messageId] = self::quoteOf($message, $writer);
        }

        return $quotes;
    }

    /**
     * The oldest answers that go along at once.
     *
     * @return array<string, string>
     */
    private function page(): array
    {
        return array_slice($this->replies, 0, self::QUOTE_LIMIT, true);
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
     * @return list<ReadShownMessagesCommand>
     */
    private function readingOf(array $versions): array
    {
        if ($versions === []) {
            return [];
        }

        $inboxIds = array_values(array_unique(array_intersect_key($this->replies, $versions)));

        return [new ReadShownMessagesCommand($inboxIds, $versions)];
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

        return $this->inboxes->findMessages($filters);
    }

    /**
     * The message as the parent reads it: which child agent wrote it, when it is still there, where, and what it says.
     * Only one that answers a message is the child agent's answer; any other is what it wrote on the way.
     *
     * @param  MessageContract  $message
     * @param  Option<Agent>  $writer
     * @return string
     */
    private static function quoteOf(MessageContract $message, Option $writer = new None()): string
    {
        $values = [
            'inbox' => $message->inboxId,
            'message' => $message->id,
            'body' => new HookRoom()->wordsOf($message),
        ];

        $isAnswer = $message->repliesToMessageId->isDefined();
        $text = $isAnswer ? 'agents.prompts.started_agent_answer' : 'agents.prompts.started_agent_words';
        $unnamedText = $isAnswer ? 'agents.prompts.unnamed_started_agent_answer' : 'agents.prompts.unnamed_started_agent_words';

        foreach ($writer as $agent) {
            return __($text, [
                'name' => $agent->familyLabel(),
                ...$values,
            ]);
        }

        return __($unnamedText, $values);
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
        $this->replies = array_filter(
            $this->replies,
            static fn (string $replyInboxId): bool => $replyInboxId !== $inboxId,
        );
    }
}
