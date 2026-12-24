<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Bus\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Chat\ChatDomain;
use Domain\Integrations\Commands\StopAllowingAllActionsInChat\StopAllowingAllActionsInChatCommand;
use Domain\Integrations\Http\Requests\ChatIntegrationStopRequest;
use Domain\Integrations\Models\DescribedService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class StopAllowingAllActionsInChatController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
    ) {}

    /**
     * Makes the chat's agents ask the owner again, and goes back to the chat.
     */
    public function __invoke(ChatIntegrationStopRequest $request, string $inbox, string $integration): RedirectResponse
    {
        $service = DescribedService::ofAccount($integration);

        $this->commands->dispatch(new StopAllowingAllActionsInChatCommand($service->id, $inbox));

        $cardHref = route('chats.integrations', ['inbox' => $inbox]);

        return $this->redirect->back(fallback: $cardHref);
    }
}
