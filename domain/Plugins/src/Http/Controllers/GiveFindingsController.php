<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Plugins\Commands\GiveFindings\GiveFindingsCommand;
use Domain\Plugins\Http\Requests\PluginFindingsGiveRequest;
use Domain\Plugins\Models\PluginCheckRun;
use Illuminate\Http\RedirectResponse;

/**
 * Gives findings of a check to an agent and goes back to the page they were chosen on.
 */
#[Policy(PluginCheckRun::class, Authorize::Update)]
final readonly class GiveFindingsController
{
    public function __construct(private CommandBus $commands, private PageActionResponder $responder) {}

    /**
     * Goes back with a notice that the task is there.
     */
    public function __invoke(PluginFindingsGiveRequest $request): RedirectResponse
    {
        $run = $request->record();

        $this->commands->dispatch(new GiveFindingsCommand($run->plugin_id, $run->id, $request->given()));

        return $this->responder->backWithNotice(__('plugins.notices.task_created'));
    }
}
