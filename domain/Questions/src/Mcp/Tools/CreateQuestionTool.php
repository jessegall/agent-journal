<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Mcp\CommandTool;
use App\Mcp\Contracts\LabelledTool;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Creates a question with the next question number.')]
final class CreateQuestionTool extends CommandTool implements LabelledTool
{
    protected string $name = 'questions_create';

    protected string $command = CreateQuestionCommand::class;

    #[Override]
    public function label(): string
    {
        return 'Asked a question';
    }

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('The decision, in a short line.')->required(),
            'context' => $schema->string()->description('What is decided, why it came up and what each option means.')->required(),
        ];
    }
}
