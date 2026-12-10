<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Deletes a question.')]
final class DeleteQuestionTool extends CommandTool
{
    protected string $name = 'questions_delete';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()->description('The id of the question.')->required(),
        ];
    }

    /**
     * Builds the command that deletes the question.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        return new DeleteQuestionCommand($actor->getKey(), $request->string('question')->toString());
    }
}
