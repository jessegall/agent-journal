<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\SignIns\SignInAnswerReader;
use Domain\Integrations\Commands\ConnectGitServer\ConnectGitServerCommand;
use Domain\Integrations\Http\Requests\ConnectGitServerRequest;
use Domain\Integrations\Services\GitServerVersionControl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Connects a Git server with what was filled in, once the server took it.
 */
final readonly class ConnectGitServerController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
        private GitServerVersionControl $server,
        private SignInAnswerReader $answers,
        private CurrentActor $current,
    ) {}

    /**
     * Has the server take the answers, keeps the account and opens it.
     */
    public function __invoke(ConnectGitServerRequest $request): RedirectResponse
    {
        $answers = $request->answers($this->answers, $this->current->actor()->actorId());
        $account = $this->commands->dispatch(new ConnectGitServerCommand($this->server->signIn($answers)));

        return $this->redirect->route('integrations.show', $account->id);
    }
}
