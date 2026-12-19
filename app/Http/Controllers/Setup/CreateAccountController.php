<?php

declare(strict_types=1);

namespace App\Http\Controllers\Setup;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\CreateAccount\CreateAccountCommand;
use App\Engine\Drivers\Accounts\Resources\AccountResource;
use App\Http\Requests\CreateAccountRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Inertia\ResponseFactory;

/**
 * Connects an account from the secret the user pasted on the accounts step, and goes back with a notice.
 */
final readonly class CreateAccountController
{
    /**
     * The notice.
     */
    private const string NOTICE = 'notice';

    public function __construct(
        private CommandBus $commands,
        private CurrentActor $current,
        private ResponseFactory $inertia,
        private Redirector $redirect,
    ) {}

    /**
     * Creates the account and says which one was connected.
     */
    public function __invoke(CreateAccountRequest $request): RedirectResponse
    {
        $data = $request->account();
        $actorId = $this->current->actor()->actorId();

        /**
         * @var AccountResource $account
         */
        $account = $this->commands->dispatch(new CreateAccountCommand($request->newAccountId(), $data));

        $this->inertia->flash(self::NOTICE, $account->connectedNotice());

        return $this->redirect->back();
    }
}
