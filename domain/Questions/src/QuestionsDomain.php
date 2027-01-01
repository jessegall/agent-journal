<?php

declare(strict_types=1);

namespace Domain\Questions;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Domain\Artifacts\ArtifactsDomain;
use Domain\Automation\AutomationDomain;
use Domain\Chat\ChatDomain;
use Domain\Comments\CommentsDomain;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Questions\Automation\DecisionExample;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Http\ChatQuestionSource;
use Domain\Questions\Http\ChildQuestionsSetting;
use Domain\Questions\Http\Menus\QuestionChatMenuExtension;
use Domain\Questions\Http\Pages\ChatQuestionPage;
use Domain\Questions\Http\Pages\QuestionsChatPage;
use Domain\Questions\Http\Pages\QuestionShowPage;
use Domain\Questions\Http\Pages\QuestionsIndexPage;
use Domain\Questions\Http\QuestionCard;
use Domain\Questions\Http\QuestionPanelItemSource;
use Domain\Questions\Marks\NewQuestionMark;
use Domain\Questions\Mcp\Tools\AnswerQuestionTool;
use Domain\Questions\Mcp\Tools\CreateQuestionTool;
use Domain\Questions\Mcp\Tools\DeleteQuestionTool;
use Domain\Questions\Mcp\Tools\IndexQuestionsTool;
use Domain\Questions\Mcp\Tools\UpdateQuestionTool;
use Domain\Questions\Models\Question;
use Domain\Questions\Scripting\QuestionCreatedTrigger;
use Domain\Questions\States\QuestionNewsState;
use Domain\Questions\States\QuestionsRootState;
use Domain\Questions\Support\AwaitedQuestionSource;
use Domain\Questions\Support\QuestionAnsweredSource;
use Domain\Questions\Support\QuestionTaskWaitSource;
use Domain\Questions\Support\QuestionWaitSource;
use Domain\Questions\Support\ShownArtifactSource;
use Domain\Questions\Support\ShownUploadSource;
use Domain\Questions\Support\WaitingQuestionSource;
use Domain\Questions\Triggers\OwnQuestionAnswered;
use Domain\Questions\Triggers\QuestionAsked;
use Domain\Questions\Triggers\ShownQuestionAnswered;
use Domain\Scripts\ScriptsDomain;
use Domain\Tasks\TasksDomain;
use Override;

/**
 * The Questions domain: a choice only the user can make, put with its context and answered once.
 */
#[Registers(
    models: ['question' => Question::class],
    commands: [
        CreateQuestionCommand::class,
        UpdateQuestionCommand::class,
        AnswerQuestionCommand::class,
        DeleteQuestionCommand::class,
    ],
    tools: [
        IndexQuestionsTool::class,
        CreateQuestionTool::class,
        UpdateQuestionTool::class,
        AnswerQuestionTool::class,
        DeleteQuestionTool::class,
    ],
    pages: [QuestionsIndexPage::class, QuestionShowPage::class, QuestionsChatPage::class, ChatQuestionPage::class],
    states: [QuestionsRootState::class, QuestionNewsState::class],
    extensions: [
        QuestionAsked::class,
        WaitingQuestionSource::class,
        AwaitedQuestionSource::class,
        ShownQuestionAnswered::class,
        DecisionExample::class,
        QuestionAnsweredSource::class,
        NewQuestionMark::class,
        QuestionCreatedTrigger::class,
        QuestionCard::class,
        ChatQuestionSource::class,
        QuestionPanelItemSource::class,
        QuestionChatMenuExtension::class,
        QuestionWaitSource::class,
        QuestionTaskWaitSource::class,
        ChildQuestionsSetting::class,
        OwnQuestionAnswered::class,
        ShownUploadSource::class,
        ShownArtifactSource::class,
    ],
)]
final readonly class QuestionsDomain implements Domain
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
            required: [AgentsDomain::class, InboxesDomain::class],
            optional: [
                ArtifactsDomain::class,
                AutomationDomain::class,
                ChatDomain::class,
                CommentsDomain::class,
                ScriptsDomain::class,
                TasksDomain::class,
            ],
        );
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
        return [dirname(__DIR__).'/routes/web.php'];
    }

    #[Override]
    public function settings(): array
    {
        return [];
    }

    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::none();
    }
}
