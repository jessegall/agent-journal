<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use App\Mcp\Contracts\LabelledTool;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a question with the next question number.')]
final class CreateQuestionTool extends CommandTool implements LabelledTool
{
    protected string $name = 'questions_create';

    public function label(): string
    {
        return 'Asked a question';
    }

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('The decision, in a short line.')->required(),
            'context' => $schema->string()->description('What is decided, why it came up and what each option means.')->required(),
        ];
    }

    /**
     * Builds the command that creates the question.
     */
    protected function commandFor(Request $request): Command
    {
        $data = CreateQuestionData::from($request);

        return new CreateQuestionCommand($data);
    }
}
