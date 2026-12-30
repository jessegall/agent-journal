<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use App\Engine\Records\Events\RecordDeletedEvent;
use App\Engine\Records\Events\RecordsDeletedEvent;
use App\Engine\Records\Events\RecordTypesDeleted;
use Domain\Chat\ChatDomain;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Commands\DeleteCommentsOfRecord\DeleteCommentsOfRecordCommand;
use Domain\Comments\Commands\DeleteCommentsOfTypes\DeleteCommentsOfTypesCommand;
use Domain\Comments\Commands\ReadComment\ReadCommentCommand;
use Domain\Comments\Commands\ReopenComment\ReopenCommentCommand;
use Domain\Comments\Commands\ResolveComment\ResolveCommentCommand;
use Domain\Comments\Commands\TellAgentsOfComments\TellAgentsOfCommentsCommand;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Events\CommentCreated;
use Domain\Comments\Events\CommentTold;
use Domain\Comments\Http\CommentMoments;
use Domain\Comments\Http\CommentsReaderExtension;
use Domain\Comments\Http\CommentTalkExtension;
use Domain\Comments\Http\Menus\CommentMenuExtension;
use Domain\Comments\Http\MessageCommentExtension;
use Domain\Comments\Http\Pages\CommentShowPage;
use Domain\Comments\Http\Pages\CommentsIndexPage;
use Domain\Comments\Listeners\DeleteCommentsOfDeletedRecord;
use Domain\Comments\Listeners\DeleteCommentsOfDeletedTypes;
use Domain\Comments\Listeners\MarkCommentsRead;
use Domain\Comments\Listeners\RemoveLinesOfClosedRecord;
use Domain\Comments\Listeners\ShowAnswerInChat;
use Domain\Comments\Listeners\ShowToldComment;
use Domain\Comments\Mcp\CommentsOverviewExtension;
use Domain\Comments\Mcp\Tools\CreateCommentTool;
use Domain\Comments\Mcp\Tools\DeleteCommentTool;
use Domain\Comments\Mcp\Tools\IndexCommentsTool;
use Domain\Comments\Mcp\Tools\UpdateCommentTool;
use Domain\Comments\Models\Comment;
use Domain\Comments\States\AnswerCommentsState;
use Domain\Comments\States\CommentsRootState;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Agents\Events\AgentNoticesShown;
use Domain\Core\Inboxes\InboxesDomain;
use Override;

/**
 * The Comments domain: a remark written on a record of any domain, such as a task or a document.
 */
#[Registers(
    models: ['comment' => Comment::class],
    commands: [
        CreateCommentCommand::class,
        UpdateCommentCommand::class,
        ResolveCommentCommand::class,
        ReopenCommentCommand::class,
        TellAgentsOfCommentsCommand::class,
        ReadCommentCommand::class,
        DeleteCommentCommand::class,
        DeleteCommentsOfRecordCommand::class,
        DeleteCommentsOfTypesCommand::class,
    ],
    tools: [IndexCommentsTool::class, CreateCommentTool::class, UpdateCommentTool::class, DeleteCommentTool::class],
    pages: [CommentsIndexPage::class, CommentShowPage::class],
    states: [CommentsRootState::class, AnswerCommentsState::class],
    extensions: [
        CommentMoments::class,
        CommentMenuExtension::class,
        CommentsReaderExtension::class,
        CommentTalkExtension::class,
        CommentsOverviewExtension::class,
        MessageCommentExtension::class,
    ],
)]
final readonly class CommentsDomain implements Domain
{
    #[Override]
    public function title(): string
    {
        return __('comments.domain.title');
    }

    #[Override]
    public function description(): string
    {
        return __('comments.domain.description');
    }

    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [InboxesDomain::class, AgentsDomain::class],
            optional: [ChatDomain::class],
        );
    }

    #[Override]
    public function listeners(): array
    {
        return [
            AgentNoticesShown::class => [MarkCommentsRead::class],
            CommentCreated::class => [ShowAnswerInChat::class],
            CommentTold::class => [ShowToldComment::class],
            RecordDeletedEvent::class => [RemoveLinesOfClosedRecord::class, DeleteCommentsOfDeletedRecord::class],
            RecordsDeletedEvent::class => [RemoveLinesOfClosedRecord::class, DeleteCommentsOfDeletedRecord::class],
            RecordTypesDeleted::class => [DeleteCommentsOfDeletedTypes::class],
        ];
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
