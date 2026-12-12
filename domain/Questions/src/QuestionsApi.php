<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\DomainApi;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Models\Question;
use Domain\Questions\Resources\QuestionResource;
use PhpOption\Option;

/**
 * The reads and writes of the Questions domain.
 */
final readonly class QuestionsApi implements DomainApi
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Reads ]----------

    /**
     * The question with the id, if there is one.
     *
     * @return Option<Question>
     */
    public function find(string $id): Option
    {
        return Question::findById($id);
    }

    /**
     * The questions with the ids, by their id.
     *
     * @param  list<string>  $ids
     * @return array<string, Question>
     */
    public function byIds(array $ids): array
    {
        $questions = Question::query()->findMany($ids);

        return $questions->keyBy('id')->all();
    }

    /**
     * Returns the question with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Question
    {
        return Question::query()->findOrFail($id);
    }

    // ----------[ Writes ]----------

    /**
     * Creates a question for the actor and gives back its resource.
     */
    public function create(CreateQuestionData $data): QuestionResource
    {
        return $this->commands->dispatch(new CreateQuestionCommand($data));
    }

    /**
     * Updates the question and gives back its resource.
     */
    public function update(string $questionId, UpdateQuestionData $data): QuestionResource
    {
        return $this->commands->dispatch(new UpdateQuestionCommand($questionId, $data));
    }

    /**
     * Answers the question and gives back its resource.
     */
    public function answer(string $questionId, AnswerQuestionData $data): QuestionResource
    {
        return $this->commands->dispatch(new AnswerQuestionCommand($questionId, $data));
    }

    /**
     * Deletes the question.
     */
    public function delete(string $questionId): void
    {
        $this->commands->dispatch(new DeleteQuestionCommand($questionId));
    }
}
