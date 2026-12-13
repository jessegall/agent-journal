<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Mcp\CommandTool;
use App\Mcp\Contracts\LabelledTool;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('questions.mcp.tools.create.description')]
final class CreateQuestionTool extends CommandTool implements LabelledTool
{
    protected string $name = 'questions_create';

    protected string $command = CreateQuestionCommand::class;

    #[Override]
    public function label(): string
    {
        return __('questions.mcp.tools.create.label');
    }

    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('questions.mcp.tools.create.title.description'))->required(),
            'context' => $schema->string()->description(__('questions.mcp.tools.create.context.description'))->required(),
        ];
    }
}
