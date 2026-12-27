<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Controllers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\CommandBus;
use App\Engine\SignIns\Contracts\OutsideService;
use App\Engine\SignIns\Dto\SignInAnswers;
use App\Engine\SignIns\Exceptions\SignInRefused;
use App\Engine\SignIns\SignInAnswerReader;
use Domain\Integrations\Commands\ConnectGitServer\ConnectGitServerCommand;
use Domain\Integrations\Exceptions\IntegrationAccountRefused;
use Domain\Integrations\Http\Requests\ConnectGitServerRequest;
use Domain\Integrations\Support\KeyDetailsFinder;
use Domain\Integrations\Support\LookUpLimiter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use SensitiveParameter;

/**
 * Connects an account at a server with Git repositories with what was filled in, once the server took it.
 */
final readonly class ConnectGitServerController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
        private SignInAnswerReader $reader,
        private CurrentActor $current,
        private LookUpLimiter $limiter,
        private KeyDetailsFinder $keys,
    ) {}

    /**
     * Has the server take the answers, keeps the account and opens it.
     */
    public function __invoke(ConnectGitServerRequest $request): RedirectResponse
    {
        $userId = $this->current->actor()->actorId();
        $service = $request->service();
        $typed = $request->answers($this->reader, $userId);

        $command = $this->limiter->during($userId, fn (): ConnectGitServerCommand => $this->signIn($service, $typed))
            ->getOrThrow(self::busyAt($service));

        $account = $this->commands->dispatch($command);

        return $this->redirect->route('integrations.show', $account->id);
    }

    /**
     * Has the service take the answers and say what it knows of the key, both within one turn at it.
     */
    private function signIn(
        OutsideService $service,
        #[SensitiveParameter] SignInAnswers $typed,
    ): ConnectGitServerCommand {
        $signIn = $service->signIn($typed);
        $server = $signIn->details->server->getOrThrow(IntegrationAccountRefused::unavailable());
        $details = $this->keys->detailsOf($service->key(), $server, $signIn->key);

        return new ConnectGitServerCommand($signIn, $service->key(), $details);
    }

    /**
     * That the last answers are still being tried, at the first field.
     */
    private static function busyAt(OutsideService $service): SignInRefused
    {
        return SignInRefused::at($service->signInFields()[0]->name, __('integrations.git_server.refused.busy'));
    }
}
