<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Questions\Commands\DeleteQuestion\DeleteQuestionCommand;
use Domain\Questions\Models\Question;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('questions_delete')]
#[Description('questions.mcp.tools.delete.description')]
#[Policy(Question::class, Authorize::Delete)]
final class DeleteQuestionTool extends CommandTool
{
    protected string $command = DeleteQuestionCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()
                ->description(__('questions.mcp.tools.delete.question.description'))
                ->required(),
        ];
    }
}
