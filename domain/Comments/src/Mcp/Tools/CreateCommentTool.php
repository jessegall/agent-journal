<?php

declare(strict_types=1);

namespace Domain\Comments\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Comments\Commands\CreateComment\CreateCommentCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('comments_create')]
#[Description('comments.mcp.tools.create.description')]
final class CreateCommentTool extends CommandTool
{
    protected string $command = CreateCommentCommand::class;

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'text' => $schema->string()->description(__('comments.mcp.tools.create.text.description'))->required(),
            'record' => $schema->string()->description(__('comments.mcp.tools.create.record.description'))->required(),
            'quote' => $schema->string()->description(__('comments.mcp.tools.create.quote.description')),
        ];
    }
}
