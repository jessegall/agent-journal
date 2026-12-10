<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Http\Enums\Icon;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionHandler;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionHandler;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionHandler;
use Domain\Questions\Data\CreateQuestionData;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Mcp\Tools\CreateQuestionTool;
use Domain\Questions\Mcp\Tools\DeleteQuestionTool;
use Domain\Questions\Mcp\Tools\UpdateQuestionTool;
use Domain\Questions\Models\Question;
use Domain\Questions\Resources\QuestionResource;
use Illuminate\Database\Eloquent\Builder;
use PhpOption\Option;

/**
 * The Questions domain: a choice only the user can make, asked with its context and answered once. The one way in for every other part.
 */
final readonly class QuestionsDomain implements Domain
{
    public function __construct(private CommandBus $commands) {}

    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function handlers(): array
    {
        return [
            CreateQuestionHandler::class,
            UpdateQuestionHandler::class,
            DeleteQuestionHandler::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateQuestionTool::class,
            UpdateQuestionTool::class,
            DeleteQuestionTool::class,
        ];
    }

    public function listeners(): array
    {
        return [];
    }

    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    public function routes(): array
    {
        return [dirname(__DIR__).'/routes/web.php'];
    }

    public function recordTypes(): array
    {
        return ['question' => Question::class];
    }

    public function searchProvider(): SearchProvider
    {
        return new QuestionSearch();
    }

    public function settings(): array
    {
        return [];
    }

    public function states(): array
    {
        return [];
    }

    /**
     * The domain's pages in the side navigation.
     */
    public function navigation(): Navigation
    {
        return Navigation::of(
            new NavigationItem('questions.index', 'Questions', Icon::Records),
        );
    }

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
     * Gives the question with the id, and fails when there is none.
     */
    public function findOrFail(string $id): Question
    {
        return Question::query()->withId($id)->firstOrFail();
    }

    /**
     * Every question, newest number first, for a list page to page.
     *
     * @return Builder<Question>
     */
    public function listQuery(): Builder
    {
        return Question::query()->newestNumberFirst();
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
        return $this->commands->dispatch(new UpdateQuestionCommand($actor->getKey(), $questionId, $data));
    }

    /**
     * Deletes the question.
     */
    public function delete(Actor $actor, string $questionId): void
    {
        $this->commands->dispatch(new DeleteQuestionCommand($actor->getKey(), $questionId));
    }
}
