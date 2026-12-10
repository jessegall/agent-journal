<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorTypeRegistry;
use App\Bus\Attributes\DispatchesCommand;
use App\Bus\Contracts\Command;
use App\Mcp\Concerns\CreatesInSelectedProject;
use App\Mcp\Support\ToolArgumentSet;
use App\Mcp\Tools\MessageWriteTool;
use App\Projects\Contracts\ProjectDestination;
use Domain\Questions\Commands\SubmitQuestion\SubmitQuestionCommand;
use Domain\Questions\Enums\QuestionType;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

/**
 * @deprecated
 */
#[IsIdempotent]
#[IsDestructive(false)]
#[Name('questions_submit')]
#[DispatchesCommand(SubmitQuestionCommand::class)]
#[Description('Ask an actor attached to an inbox a question: open, or a choice between two or more options.')]
final class QuestionSubmitTool extends MessageWriteTool
{
    use CreatesInSelectedProject;

    public function __construct(
        private readonly ActorTypeRegistry $actorTypes,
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

    protected function command(ToolArgumentSet $arguments): Command
    {
        $inboxId = $arguments->text('inbox_id');
        $target = $this->targetOf($arguments);
        $text = $arguments->text('text');
        $type = $arguments->enum('type', QuestionType::class);

        $projectId = $this->selectedProject();
        $options = $arguments->optionalList('options');

        return new SubmitQuestionCommand(
            $inboxId,
            target: $target,
            text: $text,
            type: $type,
            projectId: $projectId,
            options: $options,
        );
    }

    protected function payload(mixed $questionId): array
    {
        return ['question_id' => $questionId];
    }

    /**
     * The actor the question is asked of, of one of the actor types a request may name.
     */
    private function targetOf(ToolArgumentSet $arguments): ActorReference
    {
        $type = $arguments->oneOf('target_type', $this->actorTypes->requestTypes());

        return ActorReference::fromStored($type, $arguments->text('target_id'));
    }

    /**
     * The calling agent's project, which the question belongs to.
     */
}
