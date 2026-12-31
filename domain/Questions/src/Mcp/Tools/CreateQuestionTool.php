<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Enums\QuestionAnswerer;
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
            'choices' => $schema->array()
                ->items($schema->object([
                    'label' => $schema->string()
                        ->description(__('questions.mcp.tools.create.label.description'))
                        ->required(),
                    'note' => $schema->string()->description(__('questions.mcp.tools.create.note.description')),
                ]))
                ->max(20)
                ->description(__('questions.mcp.tools.create.choices.description')),
            'takesSeveral' => $schema->boolean()->description(__('questions.mcp.tools.create.several.description')),
            'answerer' => $schema->string()
                ->enum(QuestionAnswerer::class)
                ->description(__('questions.mcp.tools.create.answerer.description')),
        ];
    }
}
