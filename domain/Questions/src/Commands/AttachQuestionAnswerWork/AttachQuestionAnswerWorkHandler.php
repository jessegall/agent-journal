<?php

declare(strict_types=1);

namespace Domain\Questions\Commands\AttachQuestionAnswerWork;

use App\States\Contracts\StateBuilder;
use App\States\Contracts\Work\AgentStacks;
use Domain\Questions\Commands\Support\QuestionCommandHandler;
use Domain\Questions\Models\Question;
use Domain\Questions\Support\States\StartPayloads\QuestionAnswerStart;

/**
 * An asking agent gets the answer's state on its running stacks; an agent with no session running gets it when one
 * opens, and anyone else needs none.
 */
final readonly class AttachQuestionAnswerWorkHandler extends QuestionCommandHandler
{
    public function __construct(private AgentStacks $stacks, private StateBuilder $states) {}

    public function handle(AttachQuestionAnswerWorkCommand $command): void
    {
        $sender = Question::query()->findOrFail($command->questionId)->sender;

        if ($sender->isAgent()) {
            $this->stacks->pushFor($sender, $this->states->make(new QuestionAnswerStart($command->questionId)));
        }
    }
}
