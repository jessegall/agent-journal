<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Mcp\Attributes\UseWords;
use App\Mcp\JournalTool;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Models\ProjectPlugin;
use Domain\Plugins\Support\PluginUpdateAccess;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('project_plugins_compare')]
#[UseWords('plugins.mcp.tools.compare.done')]
#[Description('plugins.mcp.tools.compare.description')]
final class CompareProjectPluginTool extends JournalTool
{
    /**
     * What changes when a project moves from its release to another, with the revision to confirm the update on.
     */
    public function handle(Request $request, CurrentActor $current, PluginUpdateAccess $access): Response
    {
        $choiceId = $request->string('projectPlugin')->toString();
        $releaseId = $request->string('release')->toString();
        $plugin = Plugin::query()->whereKey($request->string('plugin')->toString())->option();

        $choice = $plugin->flatMap(
            static fn (Plugin $found): Option => $found->projectPlugins()->whereKey($choiceId)->option(),
        );

        $release = $plugin->flatMap(
            static fn (Plugin $found): Option => $found->releases()->whereKey($releaseId)->option(),
        );

        foreach ($choice as $found) {
            foreach ($release as $candidate) {
                return $this->comparisonFor($found, $candidate, $current, $access);
            }
        }

        return Response::error(__('plugins.mcp.tools.compare.missing'));
    }

    /**
     * The comparison for an actor who may read it.
     */
    private function comparisonFor(
        ProjectPlugin $choice,
        PluginRelease $candidate,
        CurrentActor $current,
        PluginUpdateAccess $access,
    ): Response {
        try {
            $access->assertMayManage($current->actor(), $choice);
        } catch (PluginRefused $refused) {
            return Response::error($refused->getMessage());
        }

        $comparison = $choice->comparisonWith($candidate);

        return Response::json([
            'seenRevision' => $choice->grant_revision,
            'isGrantExpanded' => $comparison->isGrantExpanded(),
            'comparison' => $comparison,
        ]);
    }

    /**
     * The plugin, the project's choice of it and the candidate release.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.compare.plugin.description'))->required(),
            'projectPlugin' => $schema->string()
                ->description(__('plugins.mcp.tools.compare.project_plugin.description'))->required(),
            'release' => $schema->string()->description(__('plugins.mcp.tools.compare.release.description'))
                ->required(),
        ];
    }
}
