<?php

declare(strict_types=1);

namespace Domain\Plugins\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Options\Some;
use Domain\Plugins\Commands\StagePluginRelease\StagePluginReleaseCommand;
use Domain\Plugins\Http\Requests\StagePluginReleaseRequest;
use Domain\Plugins\Http\Support\PluginRefusals;
use Domain\Plugins\Http\Support\SourcePlace;
use Domain\Plugins\Models\Plugin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Stages the release a source holds and opens its review, or goes back with why the source was refused.
 */
#[Policy(Plugin::class, Authorize::Create)]
final readonly class StagePluginReleaseController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
        private PluginRefusals $refusals,
    ) {}

    /**
     * Opens the review of the staged release; nothing of it is switched on.
     */
    public function __invoke(StagePluginReleaseRequest $request): RedirectResponse
    {
        $source = $request->source();

        return $this->refusals->answerOf(function () use ($source): RedirectResponse {
            $release = $this->commands->dispatch(new StagePluginReleaseCommand($source));

            return $this->redirect->route('plugins.releases.show', [$release->pluginId, $release->id]);
        }, new Some(SourcePlace::of($source->location)));
    }
}
