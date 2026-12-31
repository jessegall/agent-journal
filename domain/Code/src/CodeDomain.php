<?php

declare(strict_types=1);

namespace Domain\Code;

use App\Engine\Domains\Attributes\Registers;
use App\Engine\Domains\Contracts\Domain;
use App\Engine\Domains\DependencyDeclaration;
use App\Engine\Domains\Navigation;
use Domain\Chat\ChatDomain;
use Domain\Code\Commands\ChooseCodeChat\ChooseCodeChatCommand;
use Domain\Code\Commands\CommentOnCode\CommentOnCodeCommand;
use Domain\Code\Commands\ReopenCodeComment\ReopenCodeCommentCommand;
use Domain\Code\Commands\ReplyToCodeComment\ReplyToCodeCommentCommand;
use Domain\Code\Commands\ResolveCodeComment\ResolveCodeCommentCommand;
use Domain\Code\Http\ChatCodeButton;
use Domain\Code\Http\Menus\ChatCodeMenuExtension;
use Domain\Code\Http\Menus\ProjectCodeMenuExtension;
use Domain\Code\Http\Pages\ChatCodePage;
use Domain\Code\Http\Pages\ProjectCodePage;
use Domain\Code\Models\CodeChatChoice;
use Domain\Code\Models\CodeComment;
use Domain\Code\Support\ChatEditorChats;
use Domain\Code\Support\ChatWrittenPlaces;
use Domain\Core\Agents\AgentsDomain;
use Domain\Core\Inboxes\InboxesDomain;
use Domain\Projects\ProjectsDomain;
use Override;

/**
 * The Code domain: the files of a project in an editor on the whole screen.
 */
#[Registers(
    models: [
        'code_chat_choice' => CodeChatChoice::class,
        'code_comment' => CodeComment::class,
    ],
    commands: [
        ChooseCodeChatCommand::class,
        CommentOnCodeCommand::class,
        ReopenCodeCommentCommand::class,
        ReplyToCodeCommentCommand::class,
        ResolveCodeCommentCommand::class,
    ],
    extensions: [
        ProjectCodeMenuExtension::class,
        ChatCodeMenuExtension::class,
        ChatCodeButton::class,
        ChatEditorChats::class,
        ChatWrittenPlaces::class,
    ],
    pages: [ProjectCodePage::class, ChatCodePage::class],
)]
final readonly class CodeDomain implements Domain
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function title(): string
    {
        return __('code.domain.title');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function description(): string
    {
        return __('code.domain.description');
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function dependencies(): DependencyDeclaration
    {
        return new DependencyDeclaration(
            required: [AgentsDomain::class, InboxesDomain::class, ProjectsDomain::class],
            optional: [ChatDomain::class],
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function listeners(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function migrations(): string
    {
        return dirname(__DIR__).'/database/migrations';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function routes(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function settings(): array
    {
        return [];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function navigation(): Navigation
    {
        return Navigation::of();
    }
}
