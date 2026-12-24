<?php

declare(strict_types=1);

namespace Domain\Plugins\Mcp\Tools\Concerns;

use App\Engine\Options\Option;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Laravel\Mcp\Request;

/**
 * Finds the check run a call names by its plugin and its id.
 */
trait FindsCheckRun
{
    /**
     * The run, as long as the actor may read it now.
     *
     * @param  Request  $request
     * @return Option<PluginCheckRun>
     */
    private function runIn(Request $request): Option
    {
        $runId = $request->string('run')->toString();

        return Plugin::query()->whereKey($request->string('plugin')->toString())->option()
            ->flatMap(static fn (Plugin $plugin): Option => $plugin->checkRuns()->whereKey($runId)->option())
            ->filter($this->allows(...));
    }
}
