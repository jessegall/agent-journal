<?php

declare(strict_types=1);

namespace Domain\JournalLinks\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\JournalLinks\Support\OnlyTalk;
use Override;

/**
 * Holds an agent in a terminal to talking for the rest of the turn in which it read a message of a chat with another
 * journal. Its next prompt starts a turn of its own.
 */
#[State(AgentActorType::class, 'journal_links.outsider_turn', uniqueBy: new Some(['inboxId']))]
final class OutsiderTurnState extends ActorState
{
    /**
     * The inbox of the chat with the other journal.
     */
    public string $inboxId;

    /**
     * Whether the turn is over.
     */
    public bool $isOver = false;

    public function __construct(private readonly OnlyTalk $onlyTalk) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        $this->isOver = false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isOver;
    }

    // ----------[ Hooks ]----------

    /**
     * Ends with the turn, as a new prompt starts the next one.
     *
     * @return list<never>
     */
    #[Hook(HookType::PromptSubmitted)]
    public function onPromptSubmitted(): array
    {
        $this->isOver = true;

        return [];
    }

    /**
     * Refuses a tool that does more than talk in the chat, until the user lets the agents work there.
     *
     * @param  HookCall  $call
     * @return list<StateResponse>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): array
    {
        if ($this->onlyTalk->holdsIn($this->inboxId) && OnlyTalk::refuses($call, $this->inboxId)) {
            return [StateResponse::deny(OnlyTalk::refusalIn($this->inboxId))];
        }

        return [];
    }
}
