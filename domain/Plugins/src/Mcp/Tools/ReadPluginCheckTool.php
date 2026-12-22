<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Mcp\JournalTool;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\OwnerOnly;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Override;

#[Name('plugin_checks_read')]
#[Description('plugins.mcp.tools.read_check.description')]
final class ReadPluginCheckTool extends JournalTool
{
    /**
     * One check run of a plugin for an owner: its state, checkout, baseline, snapshot, findings and coverage.
     */
    public function handle(Request $request, CurrentActor $current): Response
    {
        try {
            OwnerOnly::assert($current->actor());
        } catch (PluginRefused $refused) {
            return Response::error($refused->getMessage());
        }

        $runId = $request->string('run')->toString();
        $found = Plugin::query()->whereKey($request->string('plugin')->toString())->option()
            ->flatMap(static fn (Plugin $plugin): Option => $plugin->checkRuns()->whereKey($runId)->option());

        return $found->map(self::factsOf(...))->getOrCall(
            static fn (): Response => Response::error(__('plugins.mcp.tools.read_check.missing')),
        );
    }

    /**
     * What an owner reads of the run.
     */
    private static function factsOf(PluginCheckRun $run): Response
    {
        return Response::json([
            'state' => $run->state->value,
            'project' => $run->project_id,
            'checkout' => $run->checkout_id,
            'baseline' => $run->head,
            'snapshot' => $run->snapshot_digest,
            'findings' => $run->findings ?? [],
            'coverage' => $run->coverage ?? [],
            'reason' => $run->reason,
        ]);
    }

    /**
     * The plugin and the run.
     */
    #[Override]
    public function schema(JsonSchema $schema): array
    {
        return [
            'plugin' => $schema->string()->description(__('plugins.mcp.tools.read_check.plugin.description'))
                ->required(),
            'run' => $schema->string()->description(__('plugins.mcp.tools.read_check.run.description'))
                ->required(),
        ];
    }
}
