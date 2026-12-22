<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Plugins\Commands\UpdateProjectPluginSettings\UpdateProjectPluginSettingsCommand;
use Domain\Plugins\Http\Requests\ProjectPluginRequest;
use Domain\Plugins\Http\Requests\ProjectPluginSettingsRequest;
use Domain\Plugins\Http\Support\PluginRefusals;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Http\RedirectResponse;

/**
 * Saves one change made in place on the page of a project's plugin.
 */
#[Policy(ProjectPlugin::class, Authorize::Update)]
final readonly class UpdateProjectPluginSettingsController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
        private PluginRefusals $refusals,
    ) {}

    /**
     * Saves the project's settings with the change in them and goes back.
     */
    public function __invoke(ProjectPluginRequest $request, ProjectPluginSettingsRequest $change): RedirectResponse
    {
        $choice = $request->record();
        $data = $change->changed($choice);
        $command = new UpdateProjectPluginSettingsCommand($choice->plugin_id, $choice->id, $data);

        return $this->refusals->answerOf(function () use ($command): RedirectResponse {
            $this->commands->dispatch($command);

            return $this->responder->back();
        }, new Some($request->project()->name));
    }
}
