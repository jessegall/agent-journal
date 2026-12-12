<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates a comment with the next comment number.')]
final class CreateCommentTool extends CommandTool
{
    protected string $name = 'comments_create';

    protected string $command = CreateCommentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description('The remark, in plain words.')->required(),
            'record' => $schema->string()->description('The record it is written on, as type:id.')->required(),
        ];
    }
}
