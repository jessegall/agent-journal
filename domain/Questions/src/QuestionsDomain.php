<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Scripting\Contracts\ScriptTriggerProvider;
use App\Engine\Search\Contracts\SearchProvider;
use App\Enums\Icon;
use App\Http\Menus\Contracts\MenuExtensionProvider;
use App\Http\Pages\ActionDefinition;
use App\Http\Pages\Contracts\ActionMarkProvider;
use App\Http\Pages\Contracts\RecordCardProvider;
use App\Http\Pages\Dto\MarkPreview;
use App\Http\Pages\Enums\MarkStep;
use App\Http\Screens\Contracts\ScreenProvider;
use Domain\Chat\ChatDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Http\Menus\QuestionChatMenuExtension;
use Domain\Questions\Http\Pages\QuestionsChatPage;
use Domain\Questions\Http\Pages\QuestionShowPage;
use Domain\Questions\Http\Pages\QuestionsIndexPage;
use Domain\Questions\Http\QuestionCard;
use Domain\Questions\Mcp\Tools\AnswerQuestionTool;
use Domain\Questions\Mcp\Tools\CreateQuestionTool;
use Domain\Questions\Mcp\Tools\DeleteQuestionTool;
use Domain\Questions\Mcp\Tools\IndexQuestionsTool;
use Domain\Questions\Mcp\Tools\UpdateQuestionTool;
use Domain\Questions\Models\Question;
use Domain\Questions\Scripting\QuestionCreatedTrigger;
use Override;

/**
 * The Questions domain: a choice only the user can make, put with its context and answered once.
 */
final readonly class QuestionsDomain implements ActionMarkProvider, Domain, MenuExtensionProvider, RecordCardProvider, ScreenProvider, ScriptTriggerProvider
{
    #[Override]
    public function title(): string
    {
        return __('questions.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('questions.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [
                AgentsDomain::class,
                InboxesDomain::class,
            ],
            optional: [
                ChatDomain::class,
            ],
        );
    }

    #[Override]
    public function api(): string
    {
        return QuestionsApi::class;
    }

    #[Override]
    public function commands(): array
    {
        return [
            CreateQuestionCommand::class,
            UpdateQuestionCommand::class,
            AnswerQuestionCommand::class,
            DeleteQuestionCommand::class,
        ];
    }

    #[Override]
    public function actionMarks(): array
    {
        $preview = new MarkPreview(__('questions.mark.request'), Icon::Question);

        return [
            new ActionDefinition('questions', MarkStep::Request, $preview, isDefault: true),
            new ActionDefinition('questions.question', MarkStep::Record, $preview, [CreateQuestionTool::class]),
        ];
    }

    #[Override]
    public function tools(): array
    {
        return [
            IndexQuestionsTool::class,
            CreateQuestionTool::class,
            UpdateQuestionTool::class,
            AnswerQuestionTool::class,
            DeleteQuestionTool::class,
        ];
    }

    #[Override]
    public function listeners(): array
    {
        return [];
    }

    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    #[Override]
    public function routes(): array
    {
        return [];
    }

    #[Override]
    public function screens(): array
    {
        return [
            QuestionsIndexPage::class,
            QuestionShowPage::class,
            QuestionsChatPage::class,
        ];
    }

    #[Override]
    public function menuExtensions(): array
    {
        return [
            QuestionChatMenuExtension::class,
        ];
    }

    #[Override]
    public function recordTypes(): array
    {
        return [
            'question' => Question::class,
        ];
    }

    #[Override]
    public function searchProvider(): SearchProvider
    {
        return new QuestionSearch();
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function states(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }

    #[Override]
    public function recordCards(): array
    {
        return [
            QuestionCard::class,
        ];
    }

    #[Override]
    public function scriptTriggers(): array
    {
        return [
            QuestionCreatedTrigger::class,
        ];
    }
}
