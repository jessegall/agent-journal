<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Deletes a question.')]
final class DeleteQuestionTool extends CommandTool
{
    protected string $name = 'questions_delete';

    protected string $command = DeleteQuestionCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()->description('The id of the question.')->required(),
        ];
    }
}
