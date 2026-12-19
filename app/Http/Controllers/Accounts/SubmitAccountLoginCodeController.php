<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\SubmitAccountLoginCode\SubmitAccountLoginCodeCommand;
use App\Http\Requests\AccountLoginCodeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;

/**
 * Hands a waiting provider login the code the viewer pasted back, and goes back.
 */
final readonly class SubmitAccountLoginCodeController
{
    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private Redirector $redirect,
    ) {}

    /**
     * Hands the login the code and goes back.
     */
    public function __invoke(AccountLoginCodeRequest $request): RedirectResponse
    {
        $loginId = $request->recordId();
        $actorId = $this->current->actor()->actorId();
        $code = $request->code();

        $this->commands->dispatch(new SubmitAccountLoginCodeCommand($loginId, $code));

        return $this->redirect->back();
    }
}
