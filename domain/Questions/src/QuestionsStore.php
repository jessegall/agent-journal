<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\ListQuery;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Models\Question;
use Domain\Questions\Resources\QuestionResource;
use PhpOption\Option;

/**
 * The reads and writes of the Questions domain.
 */
final readonly class QuestionsStore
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
        return Question::query()->withId($id)->firstOrFail();
    }

    /**
     * Every question, newest number first, for a list page to page.
     *
     * @return ListQuery<Question>
     */
    public function listQuery(): ListQuery
    {
        return new ListQuery(Question::query()->newestNumberFirst());
    }

    // ----------[ Writes ]----------

    /**
     * Creates a question for the actor and gives back its resource.
     */
    public function create(Actor $actor, CreateQuestionData $data): QuestionResource
    {
        return $this->commands->dispatch(new CreateQuestionCommand($actor->getKey(), $data));
    }

    /**
     * Updates the question and gives back its resource.
     */
    public function update(Actor $actor, string $questionId, UpdateQuestionData $data): QuestionResource
    {
        return $this->commands->dispatch(new UpdateQuestionCommand(
            $actor->getKey(),
            $questionId,
            $data,
        ));
    }

    /**
     * Deletes the question.
     */
    public function delete(Actor $actor, string $questionId): void
    {
        $this->commands->dispatch(new DeleteQuestionCommand($actor->getKey(), $questionId));
    }
}
