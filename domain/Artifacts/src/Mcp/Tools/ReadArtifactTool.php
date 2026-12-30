<?php

declare(strict_types=1);

namespace Domain\Artifacts\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Projects\Contracts\WorkingFolderReader;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalTool;
use Domain\Artifacts\Enums\ArtifactType;
use Domain\Artifacts\Exceptions\ArtifactRefused;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\ArtifactContent;
use Domain\Artifacts\Support\DesignSystemsInForce;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use JsonException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

/**
 * Gives the list of files of a version of an artifact, and what those the agent names hold.
 */
#[WholeOutput]
#[Name('artifacts_read')]
#[Policy(Artifact::class, Authorize::Read)]
#[Description('artifacts.mcp.tools.read.description')]
final class ReadArtifactTool extends JournalTool
{
    public function __construct(
        private readonly ArtifactContent $content,
        private readonly DesignSystemsInForce $systems,
        private readonly CurrentActor $current,
        private readonly WorkingFolderReader $folders,
    ) {}

    /**
     * Gives a version of an artifact the agent may read.
     *
     * @param  Request  $request
     * @return Response
     *
     * @throws JsonException when the answer cannot be written as JSON
     */
    public function handle(Request $request): Response
    {
        $named = Artifact::query()->whereKey($request->string('artifact')->toString())->option();
        $artifacts = $named->filter($this->allows(...));
        $paths = array_values(array_filter($request->array('files'), is_string(...)));

        foreach ($artifacts as $artifact) {
            $version = $this->versionAsked($request, $artifact);

            try {
                return self::textResponseOf($this->content->of($artifact, $version, $paths));
            } catch (DomainRefusal $refusal) {
                return Response::error($refusal->messageForAgent());
            }
        }

        foreach ($named as $system) {
            foreach ($this->openedVersionOf($system) as $version) {
                return $this->readOpened($request, $system, $version, $paths);
            }
        }

        return Response::error(__('core.policy.unavailable'));
    }

    /**
     * The version of a design system the agent may read because it counts for the agent.
     *
     * @param  Artifact  $system
     * @return Option<int>
     */
    private function openedVersionOf(Artifact $system): Option
    {
        if (! $system->type->is(ArtifactType::System)) {
            return new None();
        }

        $actor = $this->current->actor();

        return $this->systems->openedTo($actor, $system->id, $this->folders->projectKeyOf($actor));
    }

    /**
     * That one version, and no word of any other.
     *
     * @param  Request  $request
     * @param  Artifact  $system
     * @param  int  $version
     * @param  list<string>  $paths
     * @return Response
     *
     * @throws JsonException
     */
    private function readOpened(Request $request, Artifact $system, int $version, array $paths): Response
    {
        try {
            if ($request->filled('version') && $request->integer('version') !== $version) {
                throw ArtifactRefused::onlyVersion($version);
            }

            return self::textResponseOf($this->content->of($system, $version, $paths, new Some($version)));
        } catch (DomainRefusal $refusal) {
            return Response::error($refusal->messageForAgent());
        }
    }

    /**
     * The arguments of the tool.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'artifact' => $schema->string()
                ->description(__('artifacts.mcp.tools.read.artifact.description'))
                ->required(),
            'files' => $schema->array()->items($schema->string())
                ->description(__('artifacts.mcp.tools.read.files.description')),
            'version' => $schema->integer()->description(__('artifacts.mcp.tools.read.version.description')),
        ];
    }

    /**
     * The version that is asked for, or the newest.
     */
    private function versionAsked(Request $request, Artifact $artifact): int
    {
        if (! $request->filled('version')) {
            return $artifact->version;
        }

        return $request->integer('version');
    }
}
