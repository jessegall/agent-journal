<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\Attributes\MostQueries;
use App\Mcp\CommandTool;
use Domain\Questions\Commands\AnswerQuestion\AnswerQuestionCommand;
use Domain\Questions\Enums\QuestionVerdict;
use Domain\Questions\Models\Question;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('questions_answer')]
#[Policy(Question::class, Authorize::Update)]
#[Description('questions.mcp.tools.answer.description.answers_an_open')]
#[MostQueries(60, 'both cards of the agent told of the answer read it, and its notice reads it once', alike: 5)]
final class AnswerQuestionTool extends CommandTool
{
    protected string $command = AnswerQuestionCommand::class;

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()
                ->description(__('questions.mcp.tools.answer.question.description'))
                ->required(),
            'answer' => $schema->string()
                ->description(__('questions.mcp.tools.answer.description.the_answer')),
            'verdict' => $schema->string()
                ->enum(QuestionVerdict::class)
                ->description(__('questions.mcp.tools.answer.verdict.description')),
            'version' => $schema->integer()->description(__('questions.mcp.tools.answer.version.description')),
        ];
    }
}
