<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Comments\Commands\DeleteComment\DeleteCommentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a comment.')]
final class DeleteCommentTool extends CommandTool
{
    protected string $name = 'comments_delete';

    /**
     * The arguments of the tool.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'comment' => $schema->string()->description('The id of the comment.')->required(),
        ];
    }

    /**
     * Makes the command that deletes the comment.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteCommentCommand($actor->getKey(), $request->string('comment')->toString());
    }
}
