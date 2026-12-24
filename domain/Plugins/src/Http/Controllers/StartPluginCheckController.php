<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plugins\Commands\StartPluginCheck\StartPluginCheckCommand;
use Domain\Plugins\Http\Requests\PluginCheckStoreRequest;
use Domain\Plugins\Models\Plugin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Starts a check of a plugin on a project and opens the page of its run.
 */
#[Policy(Plugin::class, Authorize::Update)]
final readonly class StartPluginCheckController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Opens the run that was queued.
     */
    public function __invoke(PluginCheckStoreRequest $request): RedirectResponse
    {
        $command = new StartPluginCheckCommand($request->recordId(), $request->chosenProjectId(), $request->reach());

        $run = $this->commands->dispatch($command);

        return $this->redirect->route('plugins.checks.show', [$run->pluginId, $run->id]);
    }
}
