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
use App\Engine\Sessions\Contracts\DriverRunStore;
use App\Engine\Sessions\DriverRunFilters;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use Domain\Core\Agents\Commands\ReadShownMessages\ReadShownMessagesCommand;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Agents\States\Concerns\ForgetsReadMessages;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\MessageFilters;
use Generator;
use Illuminate\Support\Collection;
use Override;

/**
 * Keeps the answers a parent's journal subagents wrote in their assignment inboxes and quotes them to the parent in a
 * turn about the subject it started them in, at most 25 a hook, marking each read as it is quoted.
 */
#[State(Actor::class, 'agents.subagent_results', uniqueBy: new Some(['subject']))]
final class SubagentResultState extends ActorState
{
    use ForgetsLeftInboxes;
    use ForgetsReadMessages;

    /**
     * The most answers one hook quotes.
     */
    private const int QUOTE_LIMIT = 25;

    /**
     * The subject the parent started the subagents in.
     */
    public string $subject;

    /**
     * The inbox of each answer not quoted yet, by the answer's id, oldest first.
     *
     * @var array<string, string>
     */
    public array $replies = [];

    public function __construct(
        private readonly DriverRunStore $runs,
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

    // ----------[ Hooks ]----------

    /**
     * Quotes the answers when a turn about the subject starts.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        yield from $this->quotes();
    }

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
     * Quotes the answers before the next tool of a turn about the subject.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|OnDelivery>
     */
    #[Hook(HookType::ToolRequested, includesSubagents: false)]
    public function onToolRequested(HookCall $call): Generator
    {
        yield from $this->quotes();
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
        $openRun = $this->runs->findFirst(DriverRunFilters::byActors($this->actorId)->open());
        $isForSubject = $openRun->filter($this->isForSubject(...))->isDefined();

        if (! $isForSubject) {
            return;
        }

        $page = array_slice($this->replies, 0, self::QUOTE_LIMIT, true);
        $messages = $this->messagesOf($page);
        $writerIds = $messages->pluck('actorId')->values()->all();
        $writers = Agent::query()->forActorIds($writerIds)->get()->keyBy('actor_id');

        foreach ($messages as $message) {
            $writer = Option::fromValue($writers->get($message->actorId));

            yield new ContextLine(self::quoteOf($message, $writer));
        }

        yield new OnDelivery(fn (): Generator => $this->release($page, $messages));
    }

    /**
     * Lets go of the answers of the page that were deleted or read already, and reads each one quoted, which lets go of
     * it too; one that changed since it was quoted stays, to be quoted again.
     *
     * @param  array<string, string>  $page
     * @param  Collection<string, covariant MessageContract>  $messages
     * @return Generator<mixed, ReadShownMessagesCommand>
     */
    private function release(array $page, Collection $messages): Generator
    {
        $gone = array_diff_key($page, $messages->all());

        $this->replies = array_diff_key($this->replies, $gone);

        if ($messages->isNotEmpty()) {
            $inboxIds = array_values(array_unique($messages->pluck('inboxId')->all()));

            yield new ReadShownMessagesCommand($inboxIds, $messages->pluck('version', 'id')->all());
        }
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
     * The message as the parent reads it: which subagent wrote it, when it is still there, where, and what it says.
     * Only one that answers a message is the subagent's answer; any other is what it wrote on the way.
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
            'body' => $message->body,
        ];

        $isAnswer = $message->repliesToMessageId->isDefined();
        $text = $isAnswer ? 'agents.prompts.subagent_answer' : 'agents.prompts.subagent_words';
        $unnamedText = $isAnswer ? 'agents.prompts.unnamed_subagent_answer' : 'agents.prompts.unnamed_subagent_words';

        foreach ($writer as $agent) {
            return __($text, [
                'name' => $agent->familyLabel(),
                ...$values,
            ]);
        }

        return __($unnamedText, $values);
    }

    /**
     * Whether the run is about the subject the subagents were started in.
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
