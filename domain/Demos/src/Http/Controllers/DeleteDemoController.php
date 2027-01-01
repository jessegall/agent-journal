<?php

declare(strict_types=1);

namespace Domain\Demos\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Demos\Commands\DeleteDemo\DeleteDemoCommand;
use Domain\Demos\Http\Requests\DemoDeleteRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Deletes the demo, and leads to its project.
 */
final readonly class DeleteDemoController
{
    public function __construct(private CommandBus $commands) {}

    public function __invoke(DemoDeleteRequest $request): RedirectResponse
    {
        $demo = $request->demo();

        $this->commands->dispatch(new DeleteDemoCommand($demo->demoId));

        return new RedirectResponse(route('projects.show', $demo->projectId), 303);
    }
}
