<?php

declare(strict_types=1);

namespace App\Http\Controllers\Accounts;

use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Drivers\Accounts\Commands\StartAccountLogin\StartAccountLoginCommand;
use App\Http\Requests\FollowedAccountLoginRequest;
use App\Http\Requests\StartAccountLoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Uri;

/**
 * Starts a provider login for the viewer and goes back to the page, whose address then names the sign-in it follows.
 */
final readonly class StartAccountLoginController
{
    public function __construct(
        private CommandBus $commands,
        private Redirector $redirect,
        private UrlGenerator $urls,
    ) {}

    /**
     * Starts the login and goes back to the page that follows it.
     */
    public function __invoke(StartAccountLoginRequest $request): RedirectResponse
    {
        $data = $request->login();
        $login = $this->commands->dispatch(new StartAccountLoginCommand($data));
        $address = Uri::of($this->urls->previous())->withQuery([FollowedAccountLoginRequest::LOGIN => $login->id]);

        return $this->redirect->to($address->value());
    }
}
