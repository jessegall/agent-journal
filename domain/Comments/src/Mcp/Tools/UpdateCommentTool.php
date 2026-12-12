<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Comments\Commands\UpdateComment\UpdateCommentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Changes a comment; what is left out stays.')]
final class UpdateCommentTool extends CommandTool
{
    protected string $name = 'comments_update';

    protected string $command = UpdateCommentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'comment' => $schema->string()->description('The id of the comment.')->required(),
            'text' => $schema->string()->description('The remark, in plain words.'),
            'record' => $schema->string()->description('The record it is written on, as type:id.'),
        ];
    }
}
