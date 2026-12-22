<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Commands\UpdateProjectPlugin\UpdateProjectPluginCommand;
use Domain\Plugins\Data\UpdateProjectPluginData;
use Domain\Plugins\Http\Requests\ProjectPluginRequest;
use Domain\Plugins\Http\Support\PluginRefusals;
use Domain\Plugins\Models\ProjectPlugin;
use Illuminate\Http\RedirectResponse;

/**
 * Moves a project to the release that was compared, which an owner of the journal approves with it, or goes back to the
 * comparison with why it was refused.
 */
#[Policy(ProjectPlugin::class, Authorize::Update)]
final readonly class UpdateProjectPluginController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
        private PluginRefusals $refusals,
    ) {}

    /**
     * Approves the exact copy when nobody did yet and gives it to the project.
     */
    public function __invoke(ProjectPluginRequest $request): RedirectResponse
    {
        $choice = $request->record();
        $release = $request->candidate();
        $digest = $request->string('digest')->toString();
        $reviewed = UpdateProjectPluginData::new($digest, $request->integer('seenRevision'));
        $update = new UpdateProjectPluginCommand($choice->plugin_id, $choice->id, $release->id, $reviewed);

        return $this->refusals->answerOf(function () use ($release, $digest, $update, $choice): RedirectResponse {
            if ($release->isStaged()) {
                $this->commands->dispatch(new ApprovePluginReleaseCommand($release->plugin_id, $release->id, $digest));
            }

            $this->commands->dispatch($update);

            return $this->responder->redirectWithNotice(
                route('plugins.projects.show', [$choice->plugin_id, $choice->project_id]),
                __('plugins.notices.updated', ['version' => $release->version]),
            );
        }, new Some($request->project()->name));
    }
}
