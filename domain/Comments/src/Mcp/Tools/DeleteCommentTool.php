<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Deletes a comment.')]
final class DeleteCommentTool extends CommandTool
{
    protected string $name = 'comments_delete';

    protected string $command = DeleteCommentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'comment' => $schema->string()->description('The id of the comment.')->required(),
        ];
    }
}
