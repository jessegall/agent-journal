<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Answers an open question, which ends it.')]
final class AnswerQuestionTool extends CommandTool
{
    protected string $name = 'questions_answer';

    protected string $command = AnswerQuestionCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()->description('The id of the question.')->required(),
            'answer' => $schema->string()->description('The answer.')->required(),
        ];
    }
}
