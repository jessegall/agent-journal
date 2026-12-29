<?php

declare(strict_types=1);

namespace Domain\Artifacts\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\CommandTool;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Data\ArtifactIndexData;
use Domain\Artifacts\Dto\SystemInForce;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\Support\ArtifactGuide;
use Domain\Artifacts\Support\DesignSystemsInForce;
use Domain\Artifacts\Support\SystemAnswer;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Makes an artifact and answers with how one of its type is made.
 */
#[WholeOutput]
#[Name('artifacts_create')]
#[RequiresSkill('artifacts')]
#[Description('artifacts.mcp.tools.create.description')]
final class CreateArtifactTool extends CommandTool
{
    protected string $command = CreateArtifactCommand::class;

    public function __construct(
        private readonly ArtifactGuide $guide,
        private readonly CurrentActor $current,
        private readonly WorkingFolderReader $folders,
        private readonly DesignSystemsInForce $systems,
        private readonly SystemAnswer $answer,
    ) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()
                ->enum([ArtifactType::Design->value, ArtifactType::Report->value])
                ->description(__('artifacts.mcp.tools.create.type.description'))
                ->required(),
            'title' => $schema->string()->description(__('artifacts.mcp.tools.create.title.description'))->required(),
            'summary' => $schema->string()->description(__('artifacts.mcp.tools.create.summary.description')),
            'project' => $schema->string()->description(__('artifacts.mcp.tools.create.project.description')),
            'system' => $schema->string()->description(__('artifacts.mcp.tools.create.system.description')),
        ];
    }

    /**
     * The design system the new artifact is made with, as the agent is told of it; a line for a design without one, and
     * nothing for a report that asked for none.
     *
     * @param  ArtifactResource  $result
     * @return array<string, mixed>|string
     */
    private function systemOf(ArtifactResource $result): array|string
    {
        $artifact = Artifact::query()->findOrFail($result->id);
        $tie = $artifact->systemTie();

        if (Option::fromValue($tie)->isDefined()) {
            $found = $this->foundFor($artifact);

            foreach ($found as $system) {
                return $this->answer->of($system);
            }
        }

        if ($result->type->is(ArtifactType::Design)) {
            return $this->noSystemPrompt();
        }

        return '';
    }

    /**
     * What an agent reads for a design that no system counts for.
     */
    private function noSystemPrompt(): string
    {
        return __('artifacts.prompts.system.none');
    }

    /**
     * The choice the artifact was tied by.
     *
     * @param  Artifact  $artifact
     * @return Option<SystemInForce>
     */
    private function foundFor(Artifact $artifact): Option
    {
        $tied = (string) $artifact->system_artifact_id;

        $counting = $this->systems->forProject(Option::fromValue($artifact->project_key->getOrElse(null)))
            ->filter(static fn (SystemInForce $found): bool => $found->system->id === $tied);

        if ($counting->isDefined()) {
            return $counting;
        }

        return $this->systems->named($tied);
    }

    /**
     * The command for the artifact, made for the project the agent works in unless the call names one.
     */
    #[Override]
    protected function commandFor(Request $request): Command
    {
        $actor = $this->current->actor();
        $named = Option::fromValue($request->string('project')->toString());

        foreach ($named->orElse($this->folders->projectKeyOf($actor)) as $project) {
            $request->merge(['projectKey' => $project]);
        }

        return parent::commandFor($request);
    }

    /**
     * The artifact with its link, the design system it is made with, the guide of its type, the sizes and how many
     * artifacts were there before.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if (! $result instanceof ArtifactResource) {
            return parent::outputOf($result);
        }

        $actor = $this->current->actor();
        $earlier = Artifact::query()->visibleTo($actor)->whereKeyNot($result->id)->count();

        $system = $this->systemOf($result);

        return [
            'designSystem' => $system,
            'id' => $result->id,
            'number' => $result->number,
            'link' => "artifact:{$result->id}",
            'version' => $result->version,
            'earlierArtifacts' => $earlier,
            'sizes' => ArtifactIndexData::sizePrompts(),
            'guide' => $this->guide->of($result->type),
        ];
    }
}
