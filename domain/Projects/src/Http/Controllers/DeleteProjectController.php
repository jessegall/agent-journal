<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\DeleteProject\DeleteProjectCommand;
use Domain\Projects\Http\Requests\ProjectRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * Deletes a project from its menu or its page and goes to the projects list.
 */
final readonly class DeleteProjectController
{
    /**
     * The flash key the frame shows as a toast.
     */
    private const string NOTICE = 'notice';

    private const string DELETED = 'Project deleted.';

    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Deletes the project and goes to the list.
     */
    public function __invoke(ProjectRequest $request): RedirectResponse
    {
        $this->commands->dispatch(new DeleteProjectCommand($request->recordId()));
        $this->inertia->flash(self::NOTICE, self::DELETED);

        return $this->redirect->route('projects.index');
    }
}
