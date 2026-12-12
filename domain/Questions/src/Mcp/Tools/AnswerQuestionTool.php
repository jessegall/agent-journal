<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Data\AnswerQuestionData;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Answers an open question, which ends it.')]
final class AnswerQuestionTool extends CommandTool
{
    protected string $name = 'questions_answer';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()->description('The id of the question.')->required(),
            'answer' => $schema->string()->description('The answer.')->required(),
        ];
    }

    /**
     * Builds the command that answers the question.
     */
    protected function commandFor(Request $request): Command
    {
        $data = AnswerQuestionData::from($request);

        return new AnswerQuestionCommand($request->string('question')->toString(), $data);
    }
}
