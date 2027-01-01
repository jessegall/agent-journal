<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\CommandTool;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Enums\QuestionStatus;
use Domain\Questions\Models\Question;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('questions_update')]
#[Policy(Question::class, Authorize::Update)]
#[Description('questions.mcp.tools.update.description')]
final class UpdateQuestionTool extends CommandTool
{
    protected string $command = UpdateQuestionCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()
                ->description(__('questions.mcp.tools.update.question.description'))
                ->required(),
            'title' => $schema->string()->description(__('questions.mcp.tools.update.title.description')),
            'context' => $schema->string()->description(__('questions.mcp.tools.update.context.description')),
            'shows' => ShownSchema::of($schema)->description(__('questions.mcp.tools.update.shows.description')),
            'status' => $schema->string()
                ->enum([QuestionStatus::Open->value, QuestionStatus::Withdrawn->value])
                ->description(__('questions.mcp.tools.update.status.description')),
        ];
    }
}
