<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('questions_create')]
#[Description('questions.mcp.tools.create.description')]
final class CreateQuestionTool extends CommandTool
{
    protected string $command = CreateQuestionCommand::class;

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('questions.mcp.tools.create.title.description'))->required(),
            'context' => $schema->string()
                ->description(__('questions.mcp.tools.create.context.description'))
                ->required(),
        ];
    }
}
