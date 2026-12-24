<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Domain\Comments\Models\Comment;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('comments_delete')]
#[Description('comments.mcp.tools.delete.description')]
#[Policy(Comment::class, Authorize::Delete)]
final class DeleteCommentTool extends CommandTool
{
    protected string $command = DeleteCommentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'comment' => $schema->string()
                ->description(__('comments.mcp.tools.delete.comment.description'))
                ->required(),
        ];
    }
}
