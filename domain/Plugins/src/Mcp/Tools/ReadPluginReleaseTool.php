<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Mcp\JournalTool;
use Domain\Plugins\Data\PluginReleasePreviewData;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginRelease;
use Domain\Plugins\Support\OwnerOnly;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plugin_releases_read')]
#[Description('plugins.mcp.tools.read_release.description')]
final class ReadPluginReleaseTool extends JournalTool
{
    /**
     * The preview of one release of a plugin for an owner: its source, digest, files, skills and permissions.
     */
    public function handle(Request $request, CurrentActor $current): Response
    {
        try {
            OwnerOnly::assert($current->actor());
        } catch (PluginRefused $refused) {
            return Response::error($refused->getMessage());
        }

        $releaseId = $request->string('release')->toString();

        $found = Plugin::query()->whereKey($request->string('plugin')->toString())->option()
            ->flatMap(static fn (Plugin $plugin): Option => $plugin->releases()->whereKey($releaseId)->option());

        return $found->map(self::previewOf(...))->getOrCall(
            static fn (): Response => Response::error(__('plugins.mcp.tools.read_release.missing')),
        );
    }

    /**
     * The preview of the release.
     */
    private static function previewOf(PluginRelease $release): Response
    {
        return Response::json(PluginReleasePreviewData::from($release->asResource()));
    }

    /**
     * The plugin and the release.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.read_release.plugin.description'))
                ->required(),
            'release' => $schema->string()->description(__('plugins.mcp.tools.read_release.release.description'))
                ->required(),
        ];
    }
}
