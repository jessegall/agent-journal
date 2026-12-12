<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use Domain\Projects\Commands\CreateProject\CreateProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Http\Requests\CreateProjectRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * Creates a project as the current actor from the page's creation dialog.
 */
final readonly class CreateProjectController
{
    /**
     * The flash key the frame shows as a toast.
     */
    private const string NOTICE = 'notice';

    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private Redirector $redirect,
        private ResponseFactory $inertia,
    ) {}

    /**
     * Creates the project and goes back to the page.
     */
    public function __invoke(CreateProjectRequest $request): RedirectResponse
    {
        $data = CreateProjectData::from(['name' => $request->name(), 'folder' => $request->folder()]);
        $created = $this->commands->dispatch(new CreateProjectCommand($this->current->actor()->getKey(), $data));
        $this->inertia->flash(self::NOTICE, $created->createdNotice());

        return $this->redirect->back();
    }
}
