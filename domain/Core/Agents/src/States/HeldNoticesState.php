<?php

declare(strict_types=1);

namespace Domain\Core\Agents\States;

use App\Engine\Drivers\HookCall;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\ContextLine;
use App\Engine\States\Enums\HookType;
use Domain\Core\Agents\Scripting\AgentRecipient;
use Domain\Core\Agents\States\Concerns\ForgetsLeftInboxes;
use Domain\Core\Inboxes\Commands\ReadMessage\ReadMessageCommand;
use Domain\Core\Inboxes\Events\MessageDeleted;
use Domain\Core\Inboxes\Events\MessageRead;
use Generator;
use Override;

/**
 * Keeps the notices held for an agent until its next turn or tool, and wakes its program once for them.
 */
#[State(AgentRecipient::class, 'agents.held_notices', besideParent: true, uniqueBy: [])]
final class HeldNoticesState extends ActorState
{
    use ForgetsLeftInboxes;

    /**
     * The text of each held notice, by its source.
     *
     * @var array<string, string>
     */
    public array $heldNotices = [];

    /**
     * The inbox of each held notice about a message, by its source.
     *
     * @var array<string, string>
     */
    public array $heldInboxIds = [];

    /**
     * Whether the program was woken for the held notices already.
     */
    public bool $isWakeSent = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        if ($incoming instanceof self) {
            $this->heldNotices = [
                ...$this->heldNotices,
                ...$incoming->heldNotices,
            ];

            $this->heldInboxIds = [
                ...$this->heldInboxIds,
                ...$incoming->heldInboxIds,
            ];

            $this->isWakeSent = false;
        }
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->heldNotices === [];
    }

    // ----------[ Hooks ]----------

    /**
     * Gives the agent its held notices when its turn starts.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
     */
    #[Hook(HookType::SessionStarted)]
    public function onSessionStarted(HookCall $call): Generator
    {
        yield from $this->noticeLines();
    }

    /**
     * Gives the agent its held notices before its next tool.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        yield from $this->noticeLines();
    }

    /**
     * Gives the agent its held notices with the prompt it is sent.
     *
     * @param  HookCall  $call
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(HookCall $call): Generator
    {
        yield from $this->noticeLines();
    }

    /**
     * Wakes the program once for the held notices.
     *
     * @param  HookCall  $call
     * @return list<ContextLine>
     */
    #[Hook(HookType::WakeRequested)]
    public function onWakeRequested(HookCall $call): array
    {
        if ($this->isWakeSent) {
            return [];
        }

        $this->isWakeSent = true;

        return [
            new ContextLine(__('agents.states.held_notices.wake')),
        ];
    }

    // ----------[ Events ]----------

    /**
     * Lets go of the notice of a message the agent read.
     *
     * @param  MessageRead  $event
     * @return list<never>
     */
    public function onMessageRead(MessageRead $event): array
    {
        if ($event->readerId === $this->actorId) {
            $this->forget("message:{$event->messageId}");
        }

        return [];
    }

    /**
     * Lets go of the notice of a deleted message.
     *
     * @param  MessageDeleted  $event
     * @return list<never>
     */
    public function onMessageDeleted(MessageDeleted $event): array
    {
        $this->forget("message:{$event->messageId}");

        return [];
    }

    // ----------[ Internals ]----------

    /**
     * The held notices as lines, each message's notice with the read of its message; the notices are given once.
     *
     * @return Generator<mixed, ContextLine|ReadMessageCommand>
     */
    private function noticeLines(): Generator
    {
        $notices = $this->heldNotices;
        $inboxIds = $this->heldInboxIds;

        $this->heldNotices = [];
        $this->heldInboxIds = [];

        foreach ($notices as $text) {
            yield new ContextLine($text);
        }

        foreach ($inboxIds as $source => $inboxId) {
            yield new ReadMessageCommand($inboxId, substr($source, strlen('message:')));
        }
    }

    /**
     * Lets go of the notice of the source.
     */
    private function forget(string $source): void
    {
        unset($this->heldNotices[$source], $this->heldInboxIds[$source]);
    }

    /**
     * Lets go of every notice of the inbox.
     */
    private function forgetInbox(string $inboxId): void
    {
        foreach (array_keys($this->heldInboxIds, $inboxId, true) as $source) {
            $this->forget($source);
        }
    }
}
