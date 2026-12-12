<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\Navigation;
use App\Engine\Domains\NavigationItem;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Pages\Contracts\RecordCardProvider;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Http\QuestionCard;
use Domain\Questions\Mcp\Tools\AnswerQuestionTool;
use Domain\Questions\Mcp\Tools\CreateQuestionTool;
use Domain\Questions\Mcp\Tools\DeleteQuestionTool;
use Domain\Questions\Mcp\Tools\UpdateQuestionTool;
use Domain\Questions\Models\Question;

/**
 * The Questions domain: a choice only the user can make, asked with its context and answered once.
 */
final readonly class QuestionsDomain implements Domain, RecordCardProvider
{
    // ----------[ Registration ]----------

    public function requires(): array
    {
        return [];
    }

    public function api(): string
    {
        return QuestionsApi::class;
    }

    public function commands(): array
    {
        return [
            CreateQuestionCommand::class,
            UpdateQuestionCommand::class,
            AnswerQuestionCommand::class,
            DeleteQuestionCommand::class,
        ];
    }

    public function mcpTools(): array
    {
        return [
            CreateQuestionTool::class,
            UpdateQuestionTool::class,
            AnswerQuestionTool::class,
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
        return [
            dirname(__DIR__).'/routes/web.php',
        ];
    }

    public function recordTypes(): array
    {
        return [
            'question' => Question::class,
        ];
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
        return Navigation::of(new NavigationItem('questions.index', 'Questions', Icon::Records));
    }

    public function pages(): array
    {
        return [];
    }

    public function recordCards(): array
    {
        return [
            QuestionCard::class,
        ];
    }
}
