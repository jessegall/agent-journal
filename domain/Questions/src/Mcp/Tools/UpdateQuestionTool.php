<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Mcp\CommandTool;
use Domain\Questions\Commands\UpdateQuestion\UpdateQuestionCommand;
use Domain\Questions\Data\UpdateQuestionData;
use Domain\Questions\Enums\QuestionStatus;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;

#[Description('Changes a question; what is left out stays.')]
final class UpdateQuestionTool extends CommandTool
{
    protected string $name = 'questions_update';

    /**
     * The arguments the tool takes.
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'question' => $schema->string()->description('The id of the question.')->required(),
            'title' => $schema->string()->description('The decision, in a short line.'),
            'context' => $schema->string()->description('What is decided, why it came up and what each option means.'),
            'answer' => $schema->string()->description('The answer, once it is given.'),
            'status' => $schema->string()->enum(QuestionStatus::class)->description('The new status.'),
        ];
    }

    /**
     * Builds the command that updates the question.
     */
    protected function commandFor(Request $request, Actor $actor): Command
    {
        $changes = $request->only(['title', 'context', 'answer', 'status']);
        $data = UpdateQuestionData::validateAndCreate($changes);

        return new UpdateQuestionCommand($actor->getKey(), $request->string('question')->toString(), $data);
    }
}
