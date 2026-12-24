<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\StopUsingChatGithubAccount\StopUsingChatGithubAccountCommand;
use Domain\Integrations\Http\Requests\ChatIntegrationStopRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class StopUsingChatGithubAccountController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Takes the GitHub account from the chat's agents, and goes back to the chat.
     */
    public function __invoke(ChatIntegrationStopRequest $request, string $inbox, string $integration): RedirectResponse
    {
        $this->commands->dispatch(new StopUsingChatGithubAccountCommand($integration, $inbox));

        $cardHref = route('chats.integrations', ['inbox' => $inbox]);

        return $this->redirect->back(fallback: $cardHref);
    }
}
