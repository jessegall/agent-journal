<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\JournalLinks\Commands\UpdateTunnelAccess\UpdateTunnelAccessCommand;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Http\Requests\JournalTunnelUpdateRequest;
use Domain\JournalLinks\Support\SavedTunnelKeyReader;
use Illuminate\Http\RedirectResponse;

/**
 * Keeps the server or the key of a tunnel. The key goes in and never comes back to a page.
 */
final readonly class UpdateTunnelAccessController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responses,
        private SavedTunnelKeyReader $savedKeys,
        private CurrentActor $current,
    ) {}

    /**
     * Keeps what was given and goes back to the settings.
     */
    public function __invoke(JournalTunnelUpdateRequest $request, TunnelProvider $provider): RedirectResponse
    {
        $access = $request->access($this->savedKeys, $this->current);

        $this->commands->dispatch(new UpdateTunnelAccessCommand($provider, $access));

        return $this->responses->back();
    }
}
