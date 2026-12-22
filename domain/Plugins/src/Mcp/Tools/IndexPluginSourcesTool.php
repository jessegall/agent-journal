<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Mcp\JournalTool;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Support\OwnerOnly;
use Domain\Plugins\Support\PluginListReader;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plugin_sources_index')]
#[Description('plugins.mcp.tools.index_sources.description')]
final class IndexPluginSourcesTool extends JournalTool
{
    /**
     * The entries of a list of plugins for an owner, each a Git source to stage and review; reading it approves none.
     */
    public function handle(Request $request, CurrentActor $current, PluginListReader $lists): Response
    {
        try {
            OwnerOnly::assert($current->actor());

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
