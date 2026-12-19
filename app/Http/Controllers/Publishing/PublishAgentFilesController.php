<?php

declare(strict_types=1);

namespace App\Http\Controllers\Publishing;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Publishing\Commands\PublishAgentFiles\PublishAgentFilesCommand;
use App\Http\Requests\PublishAgentFilesRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * The Publish of the newest instructions and skills to the agents a page showed.
 */
final readonly class PublishAgentFilesController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Requests the delivery to the agents and goes back to the page.
     */
    public function __invoke(PublishAgentFilesRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new PublishAgentFilesCommand($request->actorIds()));

        return $this->responder->backWithNotice(__('core.controllers.publishing.published'));
    }
}
