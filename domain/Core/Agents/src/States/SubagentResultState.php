<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Sessions\DriverRunStore;
use App\Engine\Sessions\Models\DriverRun;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\States\Concerns\ForgetsReadMessages;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\InboxesApi;
use Generator;
use Override;
use Domain\Core\Inboxes\Resources\MessageResource;

/**
 * Keeps the answers a parent's journal subagents wrote in their assignment inboxes and quotes them to the parent in a
 * turn about the subject it started them in, at most 25 a hook, marking each read as it is quoted.
 */
#[State(Actor::class, 'agents.subagent_results', besideParent: true, uniqueBy: ['subject'])]
final class SubagentResultState extends ActorState
{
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
    public array $answers = [];

    public function __construct(private readonly DriverRunStore $runs, private readonly InboxesApi $inboxes) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->answers = [
                ...$this->answers,
                ...$incoming->answers,
            ];
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->answers === [];
    }

    // ----------[ Hooks ]----------

    /**
     * Quotes the answers when a turn about the subject starts.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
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
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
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
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        yield from $this->quotes();
    }

    // ----------[ Internals ]----------

    /**
     * The oldest answers quoted and marked read, while the agent's turn is about the subject; none in another turn.
     *
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
     */
    private function quotes(): Generator
    {
        $isAboutSubject = $this->runs->openRunOfActor($this->actorId)->filter($this->isAboutSubject(...))->isDefined();

        if (! $isAboutSubject) {
            return;
        }

        $page = array_slice($this->answers, 0, self::QUOTE_LIMIT, true);

        $this->answers = array_diff_key($this->answers, $page);

        foreach ($this->messagesOf($page) as $message) {
            yield new ContextLine($this->quoteOf($message));
            yield new ReadMessageCommand($message->inboxId, $message->id);
        }
    }

    /**
     * The answers of the page in the order they were written, read an inbox at a time; an answer deleted since is left
     * out.
     *
     * @param  array<string, string>  $page
     * @return list<MessageResource>
     */
    private function messagesOf(array $page): array
    {
        $idsByInbox = [];

        foreach ($page as $messageId => $inboxId) {
            $idsByInbox[$inboxId][] = $messageId;
        }

        $byId = [];

        foreach ($idsByInbox as $inboxId => $messageIds) {
            foreach ($this->inboxes->messagesOf($inboxId, $messageIds) as $message) {
                $byId[$message->id] = $message;
            }
        }

        $messages = [];

        foreach (array_keys($page) as $messageId) {
            if (array_key_exists($messageId, $byId)) {
                $messages[] = $byId[$messageId];
            }
        }

        return $messages;
    }

    /**
     * The answer as the parent reads it: which subagent wrote it, when it is still there, where, and what it says.
     */
    private function quoteOf(MessageResource $message): string
    {
        $child = Agent::query()->forActorId($message->actorId)->option();

        $values = [
            'inbox' => $message->inboxId,
            'number' => $message->number,
            'body' => $message->body,
        ];

        foreach ($child as $agent) {
            return __('agents.states.subagent_results.answer', ['name' => $agent->familyLabel(), ...$values]);
        }

        return __('agents.states.subagent_results.unnamed_answer', $values);
    }

    /**
     * Whether the run is about the subject the subagents were started in.
     */
    private function isAboutSubject(DriverRun $run): bool
    {
        return $run->subject === $this->subject;
    }

    /**
     * Lets go of the answer of a message the agent read.
     */
    private function forgetReadMessage(string $messageId): void
    {
        unset($this->answers[$messageId]);
    }
}
