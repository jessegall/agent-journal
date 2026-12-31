<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Controllers;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Engine\Options\Some;
use Domain\Projects\Http\Requests\OpenProjectChatRequest;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\NewChatRedirect;
use Illuminate\Http\RedirectResponse;

/**
 * Ends adding a project on a new chat about it.
 */
#[Policy(Project::class, Authorize::Use)]
final readonly class OpenProjectChatController
{
    public function __construct(private NewChatRedirect $chats) {}

    /**
     * Opens a new chat about the project, or home where there are no chats.
     */
    public function __invoke(OpenProjectChatRequest $request, Project $project): RedirectResponse
    {
        return $this->chats->about(new Some($project->holdingProject()->id));
    }
}
