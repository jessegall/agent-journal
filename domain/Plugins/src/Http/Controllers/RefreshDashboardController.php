<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Plugins\Commands\MakeDashboard\MakeDashboardCommand;
use Domain\Plugins\Http\Requests\PluginRequest;
use Domain\Plugins\Models\Plugin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Makes the dashboard of a plugin for a project anew, for who may start its checks.
 */
#[Policy(Plugin::class, Authorize::Update)]
final readonly class RefreshDashboardController
{
    public function __construct(private CommandBus $commands, private Redirector $redirect) {}

    /**
     * Stays on the page, which shows that it is busy.
     */
    public function __invoke(PluginRequest $request): RedirectResponse
    {
        $choice = $request->plugin()->projectPlugins()->forProject($request->chosenProjectId())->firstOrFail();

        $this->commands->dispatch(new MakeDashboardCommand($choice->plugin_id, $choice->id));

        return $this->redirect->back();
    }
}
