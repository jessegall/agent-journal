<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\SignIns\SignInAnswerReader;
use App\Http\Responses\Contracts\PageActionResponder;
use Domain\JournalLinks\Commands\SignInToTunnel\SignInToTunnelCommand;
use Domain\JournalLinks\Http\Requests\TunnelSignInRequest;
use Domain\JournalLinks\Tunnels\TunnelFinder;
use Illuminate\Http\RedirectResponse;

/**
 * Signs an owner in to the service of a tunnel. What was typed goes to the service and never comes back to a page.
 */
final readonly class SignInToTunnelController
{
    public function __construct(
        private CommandBus $commands,
        private PageActionResponder $responses,
        private TunnelFinder $tunnels,
        private SignInAnswerReader $answers,
        private CurrentActor $current,
    ) {}

    /**
     * Has the service take the answers, keeps what it gives, and goes back to the page.
     */
    public function __invoke(TunnelSignInRequest $request, string $provider): RedirectResponse
    {
        $tunnel = $this->tunnels->get($provider);
        $answers = $request->answers($this->answers, $this->current->actor()->actorId());

        $this->commands->dispatch(new SignInToTunnelCommand($tunnel->key(), $tunnel->signIn($answers)));

        return $this->responses->back();
    }
}
