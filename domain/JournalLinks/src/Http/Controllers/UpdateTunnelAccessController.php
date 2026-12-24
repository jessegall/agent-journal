<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\JournalLinks\Commands\UpdateTunnelAccess\UpdateTunnelAccessCommand;
use Domain\JournalLinks\Data\UpdateTunnelAccessData;
use Domain\JournalLinks\Enums\TunnelProvider;
use Domain\JournalLinks\Http\Requests\JournalTunnelUpdateRequest;
use Domain\JournalLinks\Support\SavedTunnelKeyReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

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
        $key = $request->savedKeyToken()->map($this->savedKey(...))->orElse($request->typedKey());
        $data = UpdateTunnelAccessData::new($request->serverName(), $key);

        $this->commands->dispatch(new UpdateTunnelAccessCommand($provider, $data));

        return $this->responses->back();
    }

    /**
     * The key of the user the token stands for; refused when it is gone.
     *
     * @param  string  $token
     * @return string
     *
     * @throws ValidationException
     */
    private function savedKey(string $token): string
    {
        $saved = $this->savedKeys->valueOf($token, $this->current->actor()->actorId());

        return $saved->getOrCall(static fn (): never => throw ValidationException::withMessages([
            'key' => __('journal-links.address.no_secret'),
        ]));
    }
}
