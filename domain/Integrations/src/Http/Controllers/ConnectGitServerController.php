<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\SignIns\Dto\SignIn;
use App\Engine\SignIns\Exceptions\SignInRefused;
use App\Engine\SignIns\SignInAnswerReader;
use Domain\Integrations\Commands\ConnectGitServer\ConnectGitServerCommand;
use Domain\Integrations\Http\Requests\ConnectGitServerRequest;
use Domain\Integrations\Services\GitServerVersionControl;
use Domain\Integrations\Support\LookUpLimiter;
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
        private LookUpLimiter $limiter,
    ) {}

    /**
     * Has the server take the answers, keeps the account and opens it.
     */
    public function __invoke(ConnectGitServerRequest $request): RedirectResponse
    {
        $userId = $this->current->actor()->actorId();
        $answers = $request->answers($this->answers, $userId);

        $signIn = $this->limiter->during($userId, fn (): SignIn => $this->server->signIn($answers))
            ->getOrThrow(SignInRefused::at('repository', __('integrations.git_server.refused.busy')));

        $account = $this->commands->dispatch(new ConnectGitServerCommand($signIn));

        return $this->redirect->route('integrations.show', $account->id);
    }
}
