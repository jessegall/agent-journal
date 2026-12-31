<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\Router;

/**
 * Leads to a new chat about a project.
 */
final readonly class NewChatRedirect
{
    public function __construct(
        private Router $router,
        private Redirector $redirect,
    ) {}

    /**
     * A new chat about the project, or home where there are no chats.
     *
     * @param  Option<string>  $projectId
     * @return RedirectResponse
     */
    public function about(Option $projectId = new None()): RedirectResponse
    {
        if (! $this->router->has('chats.new')) {
            return $this->redirect->route('home');
        }

        $query = $projectId->map(static fn (string $id): array => ['project' => $id])->getOrElse([]);

        return $this->redirect->route('chats.new', $query);
    }
}
