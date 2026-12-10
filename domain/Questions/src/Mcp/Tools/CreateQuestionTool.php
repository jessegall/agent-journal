<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Data\CreateQuestionData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Creates a question with the next question number.')]
final class CreateQuestionTool extends CommandTool
{
    protected string $name = 'questions_create';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description('The decision, in a short line.')->required(),
            'context' => $schema->string()->description('What is decided, why it came up and what each option means.')->required(),
            'answer' => $schema->string()->description('The answer, once it is given.')->required(),
        ];
    }

    /**
     * Builds the command that creates the question.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $title = $request->string('title')->toString();
        $context = $request->string('context')->toString();
        $data = CreateQuestionData::validateAndCreate(['title' => $title, 'context' => $context]);

        return new CreateQuestionCommand($actor->getKey(), $data);
    }
}
