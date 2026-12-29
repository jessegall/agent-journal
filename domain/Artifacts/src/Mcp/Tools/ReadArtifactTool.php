<?php

declare(strict_types=1);

namespace Domain\Artifacts\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Exceptions\DomainRefusal;
use App\Mcp\Attributes\WholeOutput;
use App\Mcp\JournalTool;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\ArtifactContent;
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
    public function __construct(private readonly ArtifactContent $content) {}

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
        $artifacts = Artifact::query()->whereKey($request->string('artifact')->toString())->option()
            ->filter($this->allows(...));

        foreach ($artifacts as $artifact) {
            $version = $request->filled('version') ? $request->integer('version') : $artifact->version;
            $paths = array_values(array_filter($request->array('files'), is_string(...)));

            try {
                return self::textResponseOf($this->content->of($artifact, $version, $paths));
            } catch (DomainRefusal $refusal) {
                return Response::error($refusal->messageForAgent());
            }
        }

        return Response::error(__('core.policy.unavailable'));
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
}
