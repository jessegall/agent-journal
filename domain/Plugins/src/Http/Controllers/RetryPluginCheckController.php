<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plugins\Commands\RetryPluginCheck\RetryPluginCheckCommand;
use Domain\Plugins\Http\Requests\PluginCheckRetryRequest;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Runs a check that ended again and opens the page of the new run.
 */
#[Policy(PluginCheckRun::class, Authorize::Update)]
final readonly class RetryPluginCheckController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Opens the new run.
     */
    public function __invoke(PluginCheckRetryRequest $request): RedirectResponse
    {
        $ended = $request->record();
        $run = $this->commands->dispatch(new RetryPluginCheckCommand($ended->plugin_id, $ended->id));

        return $this->redirect->route('plugins.checks.show', [$ended->plugin_id, $run->id]);
    }
}
