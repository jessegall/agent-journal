<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Mcp\CommandTool;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Enums\QuestionStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Override;

#[Description('Changes a question; what is left out stays.')]
final class UpdateQuestionTool extends CommandTool
{
    protected string $name = 'questions_update';

    protected string $command = UpdateQuestionCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()->description('The id of the question.')->required(),
            'title' => $schema->string()->description('The decision, in a short line.'),
            'context' => $schema->string()->description('What is decided, why it came up and what each option means.'),
            'status' => $schema->string()->enum(QuestionStatus::class)->description('The new status.'),
        ];
    }
}
