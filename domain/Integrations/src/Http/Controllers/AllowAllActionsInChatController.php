<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\AllowAllActionsInChat\AllowAllActionsInChatCommand;
use Domain\Integrations\Http\Requests\ChatIntegrationAllowRequest;
use Domain\Integrations\Models\DescribedService;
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
        $service = DescribedService::ofAccount($integration);

        $this->commands->dispatch(new AllowAllActionsInChatCommand($service->id, $inbox));

        $cardHref = route('chats.integrations', ['inbox' => $inbox]);

        return $this->redirect->back(fallback: $cardHref);
    }
}
