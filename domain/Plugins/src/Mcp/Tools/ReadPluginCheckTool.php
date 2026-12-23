<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools;

use App\Engine\Actors\CurrentActor;
use App\Engine\Options\Option;
use App\Mcp\JournalTool;
use Domain\Plugins\Data\CheckPanelData;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Support\CheckPanels;
use Domain\Plugins\Support\ResultRecipients;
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
     * One check run of a plugin for an actor who may read it now: its state, which checkout it checked, baseline,
     * snapshot, findings, coverage and panels. A run the actor may not read is answered as one that is not there.
     */
    public function handle(
        Request $request,
        CurrentActor $current,
        ResultRecipients $recipients,
        CheckPanels $panels,
    ): Response {
        $actorId = $current->actor()->actorId();
        $runId = $request->string('run')->toString();

        $found = Plugin::query()->whereKey($request->string('plugin')->toString())->option()
            ->flatMap(static fn (Plugin $plugin): Option => $plugin->checkRuns()->whereKey($runId)->option())
            ->filter(static fn (PluginCheckRun $run): bool => $recipients->mayRead($actorId, $run));

        foreach ($found as $run) {
            $shown = $panels->of($run);

            return self::factsOf($run, $shown);
        }

        return Response::error(__('plugins.mcp.tools.read_check.missing'));
    }

    /**
     * What is read of the run, with which checkout it checked and its result panels; a shared checkout names no one's
     * edits.
     *
     * @param  PluginCheckRun  $run
     * @param  list<CheckPanelData>  $panels
     * @return Response
     */
    private static function factsOf(PluginCheckRun $run, array $panels): Response
    {
        return Response::json([
            'state' => $run->state->value,
            'project' => $run->project_id,
            'checkout' => $run->checkout_id->getOrElse(null),
            'checkoutLabel' => $run->checkout_scope->labelFor($run->checkout_id),
            'baseline' => $run->head,
            'snapshot' => $run->snapshot_digest,
            'findings' => $run->findings ?? [],
            'coverage' => $run->coverage ?? [],
            'reason' => $run->reason,
            'panels' => $panels,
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
