<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Domain\Comments\Models\Comment;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('comments_update')]
#[Description('comments.mcp.tools.update.description')]
#[Policy(Comment::class, Authorize::Update)]
final class UpdateCommentTool extends CommandTool
{
    protected string $command = UpdateCommentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'comment' => $schema->string()
                ->description(__('comments.mcp.tools.update.comment.description'))
                ->required(),
            'text' => $schema->string()->description(__('comments.mcp.tools.update.text.description')),
            'record' => $schema->string()->description(__('comments.mcp.tools.update.record.description')),
            'isResolved' => $schema->boolean()->description(__('comments.mcp.tools.update.is_resolved.description')),
        ];
    }
}
