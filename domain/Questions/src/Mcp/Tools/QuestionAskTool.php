<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Actors\Contracts\ActorTypes;
use App\Bus\Attributes\Dispatches;
use App\Bus\Contracts\Command;
use App\Mcp\Support\ToolArguments;
use App\Mcp\Tools\MessageWriteTool;
use App\Projects\Contracts\ProjectDestination;
use App\Support\ActorReference;
use Domain\Questions\Commands\AskQuestion\AskQuestionCommand;
use Domain\Questions\Enums\QuestionType;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;
use PhpOption\None;

#[IsIdempotent]
#[IsDestructive(false)]
#[Name('questions_ask')]
#[Dispatches(AskQuestionCommand::class)]
#[Description('Ask an actor attached to an inbox a question: open, or a choice between two or more options.')]
final class QuestionAskTool extends MessageWriteTool
{
    public function __construct(
        private readonly ActorTypes $actorTypes,
        private readonly ProjectDestination $destination,
    ) {}

    protected function writeSchema(JsonSchema $schema): array
    {
        return [
            'inbox_id' => $this->recordIdArgument($schema),
            'target_type' => $schema->string()->enum($this->actorTypes->requestTypes())->required(),
            'target_id' => $schema->string()->required(),
            'text' => $schema->string()->required(),
            'type' => $schema->string()->enum(array_column(QuestionType::cases(), 'value'))->required(),
            'options' => $schema->array()->items($schema->string()),
        ];
    }

    protected function command(ToolArguments $arguments): Command
    {
        $inboxId = $arguments->text('inbox_id');
        $target = $this->targetOf($arguments);
        $text = $arguments->text('text');
        $type = $arguments->enum('type', QuestionType::class);

        $projectId = $this->projectId();
        $options = $arguments->optionalList('options');

        return new AskQuestionCommand(
            $inboxId,
            $target,
            $text,
            $type,
            $projectId,
            $options,
        );
    }

    protected function payload(mixed $questionId): array
    {
        return ['question_id' => $questionId];
    }

    /**
     * The actor the question is asked of, of one of the actor types a request may name.
     */
    private function targetOf(ToolArguments $arguments): ActorReference
    {
        $type = $arguments->oneOf('target_type', $this->actorTypes->requestTypes());

        return ActorReference::fromStored($type, $arguments->text('target_id'));
    }

    /**
     * The calling agent's project, which the question belongs to.
     */
    private function projectId(): string
    {
        return $this->destination->projectFor(None::create());
    }
}
