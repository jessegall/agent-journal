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
trait FindsPluginRun
{
    /**
     * The run, as long as the actor may read it now.
     *
     * @param  Request  $request
     * @param  list<string>  $columns
     * @return Option<PluginCheckRun>
     */
    private function runIn(Request $request, array $columns = ['*']): Option
    {
        $plugin = Plugin::query()->whereKey($request->string('plugin')->toString());

        return PluginCheckRun::queryUnder($plugin)
            ->whereKey($request->string('run')->toString())
            ->select($columns)
            ->option()
            ->filter($this->allows(...));
    }
}
