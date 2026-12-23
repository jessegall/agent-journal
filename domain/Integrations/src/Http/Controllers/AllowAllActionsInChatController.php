<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\AllowAllActionsInChat\AllowAllActionsInChatCommand;
use Domain\Integrations\Http\Requests\ChatIntegrationAllowRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class AllowAllActionsInChatController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Lets the chat's agents do everything with the account, and goes back to the chat.
     */
    public function __invoke(ChatIntegrationAllowRequest $request, string $inbox, string $integration): RedirectResponse
    {
        $this->commands->dispatch(new AllowAllActionsInChatCommand($integration, $inbox));

        $cardHref = route('chats.integrations', ['inbox' => $inbox]);

        return $this->redirect->back(fallback: $cardHref);
    }
}
