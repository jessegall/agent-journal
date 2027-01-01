<?php

declare(strict_types=1);

namespace Domain\Questions\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Mcp\CommandTool;
use App\Mcp\Contracts\Confirmable;
use Domain\Questions\Commands\CreateQuestion\CreateQuestionCommand;
use Domain\Questions\Enums\QuestionAnswerer;
use Domain\Questions\Models\Question;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('questions_create')]
#[Description('questions.mcp.tools.create.description')]
final class CreateQuestionTool extends CommandTool implements Confirmable
{
    protected string $command = CreateQuestionCommand::class;

    public function __construct(private readonly CurrentActor $current) {}

    /**
     * Whether it is the next version of what was refused last, which belongs in that same question.
     *
     * @param  Request  $request
     * @return Option<string>
     */
    #[Override]
    public function questionFor(Request $request): Option
    {
        if ($request->get('shows', []) === []) {
            return new None();
        }

        return Question::query()->forActor($this->current->actor())->latest('number')->option()
            ->filter(static fn (Question $question): bool => $question->isDenied())
            ->map(static fn (Question $question): string => __('questions.mcp.tools.create.denied_before', [
                'number' => $question->number,
                'title' => $question->title,
                'question' => $question->id,
            ]));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'title' => $schema->string()->description(__('questions.mcp.tools.create.title.description'))->required(),
            'context' => $schema->string()
                ->description(__('questions.mcp.tools.create.context.description'))
                ->required(),
            'choices' => $schema->array()
                ->items($schema->object([
                    'label' => $schema->string()
                        ->description(__('questions.mcp.tools.create.label.description'))
                        ->required(),
                    'note' => $schema->string()->description(__('questions.mcp.tools.create.note.description')),
                ]))
                ->max(20)
                ->description(__('questions.mcp.tools.create.choices.description')),
            'shows' => ShownSchema::of($schema)->description(__('questions.mcp.tools.create.shows.description')),
            'takesSeveral' => $schema->boolean()->description(__('questions.mcp.tools.create.several.description')),
            'answerer' => $schema->string()
                ->enum(QuestionAnswerer::class)
                ->description(__('questions.mcp.tools.create.answerer.description')),
        ];
    }
}
