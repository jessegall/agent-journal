<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\Plugins\Commands\ApprovePluginRelease\ApprovePluginReleaseCommand;
use Domain\Plugins\Http\Requests\PluginReleaseApproveRequest;
use Domain\Plugins\Http\Support\PluginRefusals;
use Domain\Plugins\Models\Plugin;
use Illuminate\Http\RedirectResponse;

/**
 * Approves the release an owner reviewed and opens its plugin, or goes back to the review when it changed meanwhile.
 */
#[Policy(Plugin::class, Authorize::Update)]
final readonly class ApprovePluginReleaseController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
        private PluginRefusals $refusals,
    ) {}

    /**
     * Approves the exact copy with the digest the review showed.
     */
    public function __invoke(PluginReleaseApproveRequest $request): RedirectResponse
    {
        $pluginId = $request->recordId();
        $reviewedDigest = $request->string('digest')->toString();
        $command = new ApprovePluginReleaseCommand($pluginId, $request->release()->id, $reviewedDigest);

        return $this->refusals->answerOf(function () use ($command, $pluginId): RedirectResponse {
            $this->commands->dispatch($command);

            return $this->responder->redirectWithNotice(
                route('plugins.show', $pluginId),
                __('plugins.states.approved'),
            );
        });
    }
}
