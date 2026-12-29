<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Machine\Commands\ApplyResources\ApplyResourcesCommand;
use App\Http\Requests\ApplyResourcesRequest;
use App\Http\Responses\Contracts\PageActionResponder;
use Illuminate\Http\RedirectResponse;

/**
 * Apply on the Resources section, which divides the machine as its sliders stand.
 */
final readonly class ApplyResourcesController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responder,
    ) {}

    /**
     * Applies the sliders and the switches together and goes back to the page.
     */
    public function __invoke(ApplyResourcesRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new ApplyResourcesCommand(
            waitsForMemory: $request->isLeftOn('waitsForMemory'),
            waitsForProcessor: $request->isLeftOn('waitsForProcessor'),
            dockerMegabytes: $request->chosen('total'),
            agentMegabytes: $request->chosen('agentMemory'),
            agentsAtOnce: $request->chosen('agents'),
            commandsAtOnce: $request->chosen('commands'),
            shortCommandsAtOnce: $request->chosen('shortCommands'),
        ));

        return $this->responder->back();
    }
}
