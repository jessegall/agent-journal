<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Concerns\AccessesResources;
use App\Engine\Domains\ModelQuery;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Models\Question;
use Domain\Questions\Resources\QuestionResource;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * The reads and writes of the questions for other domains.
 */
#[Scoped]
final readonly class QuestionsApi implements Contracts\QuestionsApi
{
    /**
     * @use AccessesResources<Question, QuestionResource, QuestionFilters>
     */
    use AccessesResources;

    public function __construct(private CommandBus $commands, private CurrentActor $current) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function withdraw(string $questionId, string $reason): void
    {
        $data = UpdateQuestionData::new(status: QuestionStatus::Withdrawn, reason: $reason);

        $this->commands->dispatch(new UpdateQuestionCommand($questionId, $data));
    }

    /**
     * The questions whoever acts may read.
     *
     * @return ModelQuery<Question>
     */
    private function records(): ModelQuery
    {
        return Question::query()->visibleTo($this->current->actor());
    }

    /**
     * {@inheritDoc}
     */
    private function unfiltered(): QuestionFilters
    {
        return QuestionFilters::all();
    }
}
