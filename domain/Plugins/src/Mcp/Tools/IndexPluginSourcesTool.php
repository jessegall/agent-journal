<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Mcp\JournalTool;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Support\PluginListReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plugin_sources_index')]
#[Description('plugins.mcp.tools.index_sources.description')]
#[Policy(Plugin::class, Authorize::Create)]
final class IndexPluginSourcesTool extends JournalTool
{
    /**
     * The entries of a list of plugins for an owner, each a Git source to stage and review; reading it approves none.
     */
    public function handle(Request $request, PluginListReader $lists): Response
    {
        if (! $this->allows(Plugin::class)) {
            return Response::error(__('core.policy.unavailable'));
        }

        try {
            $entries = $lists->entriesOf($request->string('list')->toString());
        } catch (PluginRefused $refused) {
            return Response::error($refused->getMessage());
        }

        return Response::json(['plugins' => $entries]);
    }

    /**
     * The address of the list.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'list' => $schema->string()->description(__('plugins.mcp.tools.index_sources.list.description'))
                ->required(),
        ];
    }
}
