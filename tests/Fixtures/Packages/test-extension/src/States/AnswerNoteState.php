<?php

declare(strict_types=1);

namespace Domain\TestExtension\States;

use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\ForActor;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Enums\HookType;
use App\Engine\States\StateResponse;
use Domain\Core\Agents\AgentActorType;
use Domain\TestExtension\Events\NoteCreated;
use Generator;
use Override;

/**
 * Keeps an agent at work after a note with a question, until it wrote a note that asks none.
 */
#[State(AgentActorType::class, 'test-extension.answer-note', uniqueBy: new Some([]))]
final class AnswerNoteState extends ActorState
{
    public bool $isAnswered = false;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function isFinished(): bool
    {
        return $this->isAnswered;
    }

    // ----------[ Hooks ]----------

    /**
     * Refuses the stop while the question is open.
     *
     * @return Generator<mixed, StateResponse>
     */
    #[Hook(HookType::StopRequested)]
    public function onStopRequested(HookCall $call): Generator
    {
        yield StateResponse::refuseStop(__('test_extension.prompts.answer_note'));
    }

    // ----------[ Events ]----------

    /**
     * Takes a note of the agent that asks nothing as the answer.
     *
     * @return list<never>
     */
    #[ForActor('actorId')]
    public function onNoteCreated(NoteCreated $event): array
    {
        if ($event->actorId === $this->actorId && ! $event->isQuestion) {
            $this->isAnswered = true;
        }

        return [];
    }
}
