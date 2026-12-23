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
use Domain\Plugins\Http\Requests\PluginProjectApplyRequest;
use Domain\Plugins\Http\Support\PluginRefusals;
use Domain\Plugins\Models\PluginRelease;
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
    public function __invoke(PluginProjectApplyRequest $request): RedirectResponse
    {
        $choice = $request->record();
        $release = $request->candidate();
        $reviewedDigest = $request->string('digest')->toString();
        $data = UpdateProjectPluginData::new($reviewedDigest, $request->integer('seenRevision'));
        $update = new UpdateProjectPluginCommand($choice->plugin_id, $choice->id, $release->id, $data);

        return $this->refusals->answerOf(function () use ($release, $reviewedDigest, $update, $choice): RedirectResponse {
            $this->approveStaged($release, $reviewedDigest);

            $this->commands->dispatch($update);

            return $this->responder->redirectWithNotice(
                route('plugins.projects.show', [$choice->plugin_id, $choice->project_id]),
                __('plugins.notices.updated', ['version' => $release->version]),
            );
        }, new Some($request->project()->name));
    }

    /**
     * Approves the exact copy when it still waits for that.
     */
    private function approveStaged(PluginRelease $release, string $reviewedDigest): void
    {
        if ($release->isStaged()) {
            $approval = new ApprovePluginReleaseCommand($release->plugin_id, $release->id, $reviewedDigest);

            $this->commands->dispatch($approval);
        }
    }
}
