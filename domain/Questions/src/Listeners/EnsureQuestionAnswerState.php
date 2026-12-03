<?php

declare(strict_types=1);

namespace Domain\Questions\Listeners;

use App\Bus\Attributes\Listeners\InCommandTransaction;
use App\Bus\Contracts\Events\Listener;
use App\States\Contracts\StateBuilder as StateBuilderContract;
use App\States\Contracts\Work\AgentStacks;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Models\Question;
use Domain\Questions\Support\States\StartPayloads\QuestionAnswerStart;

/**
 * Puts the answer on its asking agent's running stacks in the answer's transaction, so the answer stays pending there
 * until the agent reads it; an agent with no session running gets it when one opens.
 */
#[InCommandTransaction]
final readonly class EnsureQuestionAnswerState implements Listener
{
    public function __construct(private AgentStacks $stacks, private StateBuilderContract $states) {}

    public function handle(QuestionAnswered $event): void
    {
        $sender = Question::query()->findOrFail($event->questionId)->sender;

        if ($sender->isAgent()) {
            $this->stacks->pushFor($sender, $this->states->make(new QuestionAnswerStart($event->questionId)));
        }
    }
}
