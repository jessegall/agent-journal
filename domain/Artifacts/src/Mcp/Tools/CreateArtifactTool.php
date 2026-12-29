<?php

declare(strict_types=1);

namespace Domain\Artifacts\Mcp\Tools;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Command;
use App\Engine\Options\Option;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Mcp\Attributes\RequiresSkill;
use App\Mcp\CommandTool;
use Domain\Artifacts\Commands\CreateArtifact\CreateArtifactCommand;
use Domain\Artifacts\Data\ArtifactIndexData;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Resources\ArtifactResource;
use Domain\Artifacts\Support\ArtifactGuide;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Makes an artifact and answers with how one of its type is made.
 */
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
    ) {}

    /**
     * The arguments the tool takes.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'type' => $schema->string()
                ->enum(ArtifactType::class)
                ->description(__('artifacts.mcp.tools.create.type.description'))
                ->required(),
            'title' => $schema->string()->description(__('artifacts.mcp.tools.create.title.description'))->required(),
            'summary' => $schema->string()->description(__('artifacts.mcp.tools.create.summary.description')),
            'project' => $schema->string()->description(__('artifacts.mcp.tools.create.project.description')),
        ];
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
     * The artifact with its link, the guide of its type, the sizes and how many artifacts were there before.
     */
    #[Override]
    protected function outputOf(mixed $result): mixed
    {
        if (! $result instanceof ArtifactResource) {
            return parent::outputOf($result);
        }

        $actor = $this->current->actor();
        $earlier = Artifact::query()->visibleTo($actor)->whereKeyNot($result->id)->count();

        return [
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
